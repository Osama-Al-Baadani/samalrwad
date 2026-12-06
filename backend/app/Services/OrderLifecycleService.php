<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderLifecycleService
{
    public function restoreResources(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->first();
            if (!$locked || !$locked->inventory_deducted) {
                return;
            }

            foreach ($locked->items ?? [] as $item) {
                $pid = (int) ($item['id'] ?? 0);
                $vid = !empty($item['variation_id']) ? (int) $item['variation_id'] : null;
                $qty = max(1, (int) ($item['quantity'] ?? 1));

                if ($vid) {
                    $variation = ProductVariation::where('id', $vid)->lockForUpdate()->first();
                    if ($variation && $variation->stock_quantity !== null) {
                        $newQty = (int) $variation->stock_quantity + $qty;
                        $variation->update([
                            'stock_quantity' => $newQty,
                            'stock_status'   => 'instock',
                        ]);
                    }
                }

                if ($pid > 0) {
                    $product = Product::where('id', $pid)->lockForUpdate()->first();
                    if ($product) {
                        $updates = ['total_sales' => max(0, (int) $product->total_sales - $qty)];
                        if (!$vid && $product->manage_stock && $product->stock_quantity !== null) {
                            $updates['stock_quantity'] = (int) $product->stock_quantity + $qty;
                            $updates['stock_status']   = 'instock';
                        }
                        $product->update($updates);
                    }
                }
            }

            if (!empty($locked->coupon_code)) {
                $coupon = Coupon::whereRaw('UPPER(code) = ?', [strtoupper($locked->coupon_code)])
                    ->lockForUpdate()
                    ->first();
                if ($coupon && $coupon->usage_count > 0) {
                    $coupon->decrement('usage_count');
                }
            }

            $locked->update(['inventory_deducted' => false]);
        });
    }

    public function refundWalletIfNeeded(Order $order, string $reason = 'استرداد مبلغ طلب ملغي'): bool
    {
        $walletAmount = (float) $order->wallet_amount;
        if ($walletAmount <= 0 || !$order->woo_customer_id) {
            return false;
        }

        return DB::transaction(function () use ($order, $walletAmount, $reason) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->first();
            if (!$locked || $locked->wallet_refunded) {
                return false;
            }

            if (!in_array($locked->status, ['paid', 'cod', 'confirmed', 'shipped', 'delivered', 'cancelled'], true)) {
                return false;
            }

            $refunded = app(WalletService::class)->refund(
                (int) $locked->woo_customer_id,
                $walletAmount,
                "{$reason} #{$locked->id}",
                $locked->id
            );

            if ($refunded) {
                $locked->update(['wallet_refunded' => true]);
            }

            return $refunded;
        });
    }

    public function notifyDeliveryStatusChange(Order $order, string $newDeliveryStatus): void
    {
        if (empty($order->customer_phone)) {
            return;
        }

        $messages = [
            'confirmed' => ['✅ تم تأكيد طلبك', "تم تأكيد طلبك #{$order->id} وجارٍ تجهيزه."],
            'preparing' => ['📦 جارٍ تحضير طلبك', "فريقنا يقوم الآن بتحضير طلبك #{$order->id}."],
            'shipped'   => ['🚚 طلبك في الطريق إليك', "انطلق المندوب لتوصيل طلبك #{$order->id}."],
            'delivered' => ['🎉 تم تسليم طلبك', "تم تسليم طلبك #{$order->id} بنجاح. نتمنى لك تجربة رائعة!"],
            'cancelled' => ['❌ تم إلغاء الطلب', "تم إلغاء طلبك #{$order->id}. في حال الدفع بالمحفظة تم استرداد الرصيد."],
        ];

        if (!isset($messages[$newDeliveryStatus])) {
            return;
        }

        [$title, $body] = $messages[$newDeliveryStatus];
        $phone          = Customer::normalizePhone($order->customer_phone);

        $fcmToken = DB::table('customer_fcm_tokens')
            ->where('phone', $phone)
            ->orWhere('phone', $order->customer_phone)
            ->value('fcm_token');

        if (!$fcmToken) {
            return;
        }

        rescue(fn () => app(FcmService::class)->sendToDevice(
            $fcmToken,
            $title,
            $body,
            [
                'type'            => 'order_status',
                'route'           => '/orders',
                'order_id'        => (string) $order->id,
                'delivery_status' => $newDeliveryStatus,
            ]
        ));
    }

    public function sendSnapchatPurchaseOnce(Order $order): void
    {
        if ($order->snapchat_purchase_sent || empty($order->customer_phone)) {
            return;
        }

        try {
            $sent = app(SnapchatConversionsService::class)->sendPurchase(
                phone: $order->customer_phone,
                value: (float) $order->total,
                orderId: (string) $order->id,
            );
            if ($sent) {
                $order->update(['snapchat_purchase_sent' => true]);
            }
        } catch (\Throwable $e) {
            Log::warning('[OrderLifecycleService] Snapchat CAPI failed', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
