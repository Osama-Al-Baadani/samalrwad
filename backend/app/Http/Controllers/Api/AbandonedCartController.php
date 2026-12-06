<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesCustomer;
use App\Http\Controllers\Controller;
use App\Models\AbandonedCart;
use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\CheckoutPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AbandonedCartController extends Controller
{
    use AuthorizesCustomer;

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'       => 'nullable|string|max:120',
            'phone'      => 'required|string|max:20',
            'cart_items' => 'required|array|max:100',
            'total'      => 'required|numeric|min:0',
        ]);

        $phone = Customer::normalizePhone($data['phone']);
        if (!preg_match('/^05\d{8}$/', $phone)) {
            return response()->json(['message' => 'رقم الجوال غير صحيح'], 422);
        }

        AbandonedCart::updateOrCreate(
            ['phone' => $phone],
            [
                'name'        => $data['name'] ?? '',
                'cart_items'  => $data['cart_items'],
                'total'       => $data['total'],
                'status'      => AbandonedCart::STATUS_NEW,
                'reminded_at' => null,
            ]
        );

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, string $phone): JsonResponse
    {
        $normalized = Customer::normalizePhone($phone);
        $this->authorizeCustomerPhone($request, $normalized);

        AbandonedCart::whereIn('phone', array_unique([$phone, $normalized]))->delete();

        return response()->json(['success' => true]);
    }

    public function convertToOrder(Request $request, AbandonedCart $cart): JsonResponse
    {
        if ($cart->status === AbandonedCart::STATUS_CONVERTED) {
            return response()->json(['error' => 'تم تحويل هذه السلة إلى طلب مسبقاً'], 409);
        }

        $data = $request->validate([
            'payment_method' => 'required|in:cod,bank_transfer',
            'address'        => 'nullable|string|max:500',
            'city'           => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $items    = is_array($cart->cart_items) ? $cart->cart_items : json_decode((string) $cart->cart_items, true);
        $rawItems = collect($items ?? [])->map(fn ($i) => [
            'id'           => (int) ($i['product_id'] ?? $i['id'] ?? 0),
            'variation_id' => !empty($i['variation_id']) ? (int) $i['variation_id'] : null,
            'quantity'     => max(1, (int) ($i['qty'] ?? $i['quantity'] ?? 1)),
        ])->filter(fn ($i) => $i['id'] > 0)->values()->all();

        if (empty($rawItems)) {
            return response()->json(['error' => 'لا توجد منتجات صالحة'], 422);
        }

        $city     = $data['city'] ?: 'الرياض';
        $address  = $data['address'] ?: 'يحدد لاحقاً';
        $settings = AppSetting::current();
        $pricing  = app(CheckoutPricingService::class);

        $order = DB::transaction(function () use ($cart, $data, $rawItems, $city, $address, $settings, $pricing) {
            $productIds = array_values(array_unique(array_column($rawItems, 'id')));
            $products   = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            $subtotal      = 0.0;
            $enrichedItems = [];

            foreach ($rawItems as $line) {
                $p = $products->get($line['id']);
                if (!$p) {
                    continue;
                }
                $qty       = $line['quantity'];
                $unitPrice = (float) $p->price;
                $subtotal  = round($subtotal + ($unitPrice * $qty), 2);

                if ($p->manage_stock && $p->stock_quantity !== null) {
                    $newQty = max(0, (int) $p->stock_quantity - $qty);
                    $p->update([
                        'stock_quantity' => $newQty,
                        'stock_status'   => $newQty > 0 ? 'instock' : 'outofstock',
                        'total_sales'    => (int) $p->total_sales + $qty,
                    ]);
                } else {
                    $p->increment('total_sales', $qty);
                }

                $enrichedItems[] = [
                    'id'         => $p->id,
                    'name'       => $p->name,
                    'sku'        => $p->sku,
                    'image'      => $p->primary_image_url,
                    'quantity'   => $qty,
                    'price'      => $unitPrice,
                    'bundle_qty' => $p->bundle_qty,
                ];
            }

            if (empty($enrichedItems)) {
                abort(response()->json(['error' => 'المنتجات في السلة لم تعد موجودة في الكتالوج'], 422));
            }

            $deliveryFee = $pricing->resolveDeliveryFee($settings, $city, $subtotal, $cart->phone);
            $codFee      = ($data['payment_method'] === 'cod' && $settings->cod_fee_enabled) ? (float) $settings->cod_fee_amount : 0.0;
            $total       = round($subtotal + $deliveryFee + $codFee, 2);
            $taxAmount   = $pricing->calculateVatAfterDiscount($subtotal, 0.0);

            $order = Order::create([
                'customer_name'      => $cart->name ?: 'عميل',
                'customer_phone'     => Customer::normalizePhone($cart->phone) ?: $cart->phone,
                'address'            => $address,
                'city'               => $city,
                'subtotal'           => $subtotal,
                'delivery_fee'       => $deliveryFee,
                'discount'           => 0,
                'wallet_amount'      => 0,
                'cod_fee'            => $codFee,
                'total'              => $total,
                'tax_amount'         => $taxAmount,
                'status'             => $data['payment_method'] === 'cod' ? 'cod' : 'pending',
                'inventory_deducted' => true,
                'delivery_status'    => 'pending',
                'payment_method'     => $data['payment_method'],
                'source'             => 'abandoned_cart_recovery',
                'notes'              => 'طلب محوّل من سلة مهجورة' . (!empty($data['notes']) ? ' — ' . $data['notes'] : ''),
                'items'              => $enrichedItems,
            ]);

            $cart->update([
                'status'       => AbandonedCart::STATUS_CONVERTED,
                'woo_order_id' => (string) $order->id,
            ]);

            return $order;
        });

        return response()->json([
            'success'      => true,
            'order_id'     => $order->id,
            'woo_order_id' => $order->id,
        ]);
    }

    public function updateStatus(Request $request, AbandonedCart $cart): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|in:new,contacted,converted,lost',
        ]);

        $updates = ['status' => $data['status']];
        if ($data['status'] === AbandonedCart::STATUS_CONTACTED) {
            $updates['contacted_at'] = now();
        }

        $cart->update($updates);

        return response()->json(['success' => true]);
    }
}
