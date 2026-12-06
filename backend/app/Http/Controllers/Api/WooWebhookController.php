<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SnapchatConversionsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WooWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $secret = (string) config('services.woocommerce.webhook_secret', '');
        if ($secret === '') {
            Log::error('WooCommerce webhook rejected: WC_WEBHOOK_SECRET is not configured');
            return response()->json(['error' => 'Webhook not configured'], 503);
        }

        $signature = (string) $request->header('X-WC-Webhook-Signature', '');
        $expected  = base64_encode(hash_hmac('sha256', $request->getContent(), $secret, true));
        if ($signature === '' || !hash_equals($expected, $signature)) {
            Log::warning('WooCommerce webhook signature mismatch', ['ip' => $request->ip()]);
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $data  = $request->all();
        $topic = (string) $request->header('X-WC-Webhook-Topic', '');
        if (!str_starts_with($topic, 'order.')) {
            return response()->json(['ok' => true]);
        }

        $wooId = $data['id'] ?? null;
        if (!$wooId) {
            return response()->json(['ok' => true]);
        }

        $billing      = $data['billing'] ?? [];
        $customerName = trim(($billing['first_name'] ?? '') . ' ' . ($billing['last_name'] ?? '')) ?: 'غير محدد';
        $city         = $billing['city'] ?? '';

        $lineItems = array_map(fn ($item) => [
            'id'       => $item['product_id'] ?? $item['id'] ?? 0,
            'name'     => $item['name'] ?? '',
            'quantity' => $item['quantity'] ?? 1,
            'price'    => (float) ($item['price'] ?? 0),
            'sku'      => $item['sku'] ?? '',
            'image'    => $item['image']['src'] ?? '',
        ], $data['line_items'] ?? []);

        $wooStatus   = $data['status'] ?? 'pending';
        $localStatus = match ($wooStatus) {
            'processing' => 'paid',
            'completed'  => 'delivered',
            'on-hold'    => 'pending',
            'pending'    => 'pending',
            'cancelled'  => 'cancelled',
            'refunded'   => 'cancelled',
            'failed'     => 'failed',
            default      => 'pending',
        };

        $existing = Order::where('woo_order_id', (string) $wooId)->first();

        $attrs = [
            'customer_name'  => $customerName,
            'customer_phone' => $billing['phone'] ?? '',
            'customer_email' => $billing['email'] ?? '',
            'address'        => $billing['address_1'] ?? '',
            'city'           => $city,
            'total'          => (float) ($data['total'] ?? 0),
            'tax_amount'     => (float) ($data['total_tax'] ?? 0),
            'status'         => $localStatus,
            'notes'          => $data['customer_note'] ?? '',
            'items'          => $lineItems,
        ];

        if ($existing) {
            $order = tap($existing)->update($attrs);
        } else {
            $subtotal = collect($data['line_items'] ?? [])
                ->sum(fn ($item) => (float) ($item['total'] ?? 0) + (float) ($item['total_tax'] ?? 0));

            $deliveryFee = round(
                (float) ($data['shipping_total'] ?? 0) + (float) ($data['shipping_tax'] ?? 0),
                2
            );

            $walletAmount = 0.0;
            $codFee       = 0.0;
            foreach ($data['fee_lines'] ?? [] as $fee) {
                if (($fee['name'] ?? '') === 'دفع بالمحفظة') {
                    $walletAmount = abs((float) ($fee['total'] ?? 0));
                } elseif (($fee['name'] ?? '') === 'رسوم الدفع عند الاستلام') {
                    $codFee = (float) ($fee['total'] ?? 0);
                }
            }

            $order = Order::create($attrs + [
                'woo_order_id'  => (string) $wooId,
                'subtotal'      => $subtotal,
                'delivery_fee'  => $deliveryFee,
                'discount'      => (float) ($data['discount_total'] ?? 0),
                'wallet_amount' => $walletAmount,
                'cod_fee'       => $codFee,
            ]);
        }

        if (in_array($localStatus, ['paid', 'delivered'], true) && !$order->snapchat_purchase_sent) {
            $sent = app(SnapchatConversionsService::class)->sendPurchase(
                phone: $order->customer_phone,
                value: (float) $order->total,
                orderId: (string) $wooId,
            );
            if ($sent) {
                $order->update(['snapchat_purchase_sent' => true]);
            }
        }

        return response()->json(['ok' => true]);
    }
}
