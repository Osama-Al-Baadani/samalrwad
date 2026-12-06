<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesCustomer;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\WelcomeOfferClaim;
use App\Services\CheckoutPricingService;
use App\Services\OrderLifecycleService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    use AuthorizesCustomer;

    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_name'        => 'required|string|max:255',
            'customer_phone'       => 'required|string|max:30',
            'customer_email'       => 'nullable|email|max:255',
            'address'              => 'required|string|max:500',
            'city'                 => 'required|string|max:100',
            'delivery_fee'         => 'nullable|numeric|min:0|max:200',
            'wallet_amount'        => 'nullable|numeric|min:0',
            'coupon_code'          => 'nullable|string|max:50',
            'payment_method'       => 'nullable|string|in:card,cod',
            'source'               => 'nullable|string|max:30',
            'return_url_base'      => 'nullable|url|max:500',
            'notes'                => 'nullable|string|max:1000',
            'delivery_type'        => 'nullable|string|max:100',
            'lat'                  => 'nullable|numeric|between:-90,90',
            'lng'                  => 'nullable|numeric|between:-180,180',
            'woo_customer_id'      => 'nullable|integer',
            'idempotency_key'      => 'nullable|string|max:64',
            'meta_data'            => 'nullable|array',
            'items'                => 'required|array|min:1|max:100',
            'items.*.id'           => 'required|integer|min:1',
            'items.*.variation_id' => 'nullable|integer|min:1',
            'items.*.quantity'     => 'required|integer|min:1|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $idempotencyKey = $request->input('idempotency_key');
        if ($idempotencyKey) {
            $existing = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $this->respondForExistingOrder($existing, $request->input('return_url_base'));
            }
        }

        $settings      = AppSetting::current();
        $paymentMethod = $request->input('payment_method', 'card') === 'cod' ? 'cod' : 'card';

        if ($paymentMethod === 'cod' && !$settings->cod_enabled) {
            return response()->json(['message' => 'الدفع عند الاستلام غير متاح حالياً'], 422);
        }

        $normalizedPhone    = Customer::normalizePhone((string) $request->customer_phone);
        $verifiedCustomerId = $this->verifiedCustomerId($request, $request->input('woo_customer_id'));

        $lat = $request->filled('lat') ? (float) $request->lat : null;
        $lng = $request->filled('lng') ? (float) $request->lng : null;
        $gps = ($lat !== null && $lng !== null) ? "{$lat},{$lng}" : null;

        $allowedMetaKeys = [
            '_wc_order_attribution_utm_source',
            '_af_media_source',
            '_af_campaign',
        ];
        $metaLookup = collect($request->input('meta_data', []))
            ->filter(fn ($m) => is_array($m) && in_array($m['key'] ?? '', $allowedMetaKeys, true))
            ->mapWithKeys(fn ($m) => [$m['key'] => is_scalar($m['value'] ?? null) ? (string) $m['value'] : null]);

        $pricing = app(CheckoutPricingService::class);
        $wallet  = app(WalletService::class);

        try {
            $order = DB::transaction(function () use (
                $request,
                $idempotencyKey,
                $settings,
                $paymentMethod,
                $normalizedPhone,
                $verifiedCustomerId,
                $lat,
                $lng,
                $gps,
                $metaLookup,
                $pricing,
                $wallet
            ) {
                if ($idempotencyKey) {
                    $existing = Order::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                $priced = $pricing->validateAndPriceItems(
                    $request->input('items', []),
                    $settings,
                    $normalizedPhone,
                    $verifiedCustomerId
                );

                $subtotal         = $priced['subtotal'];
                $enrichedItems    = $priced['items'];
                $productIds       = $priced['product_ids'];
                $itemSubtotals    = $priced['item_subtotals'];
                $lockedProducts   = $priced['locked_products'];
                $lockedVariations = $priced['locked_variations'];

                $deliveryFee = $pricing->resolveDeliveryFee(
                    $settings,
                    (string) $request->city,
                    $subtotal,
                    $normalizedPhone,
                    $lat,
                    $lng
                );

                $discount           = 0.0;
                $appliedCouponModel = null;
                $appliedCouponCode  = null;

                if ($request->filled('coupon_code')) {
                    $couponEval = Coupon::evaluate(
                        (string) $request->coupon_code,
                        $subtotal,
                        $productIds,
                        $itemSubtotals,
                        lockRow: true
                    );
                    if (!$couponEval['valid']) {
                        throw ValidationException::withMessages([
                            'coupon_code' => [$couponEval['message'] ?? 'كود الخصم غير صالح'],
                        ]);
                    }
                    $discount = (float) $couponEval['data']['discount_amount'];
                    if (!empty($couponEval['data']['free_shipping'])) {
                        $deliveryFee = 0.0;
                    }
                    $appliedCouponModel = $couponEval['coupon'] ?? null;
                    $appliedCouponCode  = $appliedCouponModel?->code;
                }

                $codFee              = ($paymentMethod === 'cod' && $settings->cod_fee_enabled) ? (float) $settings->cod_fee_amount : 0.0;
                $payableBeforeWallet = max(0.0, round($subtotal + $deliveryFee + $codFee - $discount, 2));
                $walletAmount        = 0.0;

                if ($request->filled('wallet_amount') && $verifiedCustomerId) {
                    $lockedCustomer = Customer::where('id', $verifiedCustomerId)->lockForUpdate()->first();
                    $realBalance    = $lockedCustomer ? (float) $lockedCustomer->wallet_balance : 0.0;
                    $requested      = (float) $request->wallet_amount;
                    $walletAmount   = round(max(0.0, min($requested, $realBalance, $payableBeforeWallet)), 2);
                }

                $total         = max(0.0, round($payableBeforeWallet - $walletAmount, 2));
                $taxAmount     = $pricing->calculateVatAfterDiscount($subtotal, $discount);
                $initialStatus = $paymentMethod === 'cod' ? 'cod' : ($total <= 0 ? 'paid' : 'pending');

                if ($appliedCouponModel) {
                    $appliedCouponModel->increment('usage_count');
                }

                if ($priced['welcome_gift_claimed'] && $normalizedPhone !== '') {
                    WelcomeOfferClaim::firstOrCreate(
                        ['phone' => $normalizedPhone],
                        ['coupon_code' => 'GIFT']
                    );
                }

                foreach ($enrichedItems as $item) {
                    $qty = (int) $item['quantity'];
                    if (!empty($item['variation_id'])) {
                        $v = $lockedVariations->get($item['variation_id']);
                        if ($v && $v->stock_quantity !== null) {
                            $newVarQty = max(0, (int) $v->stock_quantity - $qty);
                            $v->update([
                                'stock_quantity' => $newVarQty,
                                'stock_status'   => $newVarQty > 0 ? 'instock' : 'outofstock',
                            ]);
                        }
                    }

                    $p = $lockedProducts->get($item['id']);
                    if ($p) {
                        $updates = ['total_sales' => (int) $p->total_sales + $qty];
                        if (empty($item['variation_id']) && $p->manage_stock && $p->stock_quantity !== null) {
                            $newQty = max(0, (int) $p->stock_quantity - $qty);
                            $updates['stock_quantity'] = $newQty;
                            $updates['stock_status']   = $newQty > 0 ? 'instock' : 'outofstock';
                        }
                        $p->update($updates);
                    }
                }

                $order = Order::create([
                    'idempotency_key'          => $idempotencyKey,
                    'customer_name'            => $request->customer_name,
                    'customer_phone'           => $normalizedPhone ?: $request->customer_phone,
                    'customer_email'           => $request->customer_email,
                    'address'                  => $request->address,
                    'city'                     => $request->city,
                    'subtotal'                 => $subtotal,
                    'delivery_fee'             => $deliveryFee,
                    'discount'                 => $discount,
                    'coupon_code'              => $appliedCouponCode,
                    'wallet_amount'            => $walletAmount,
                    'cod_fee'                  => $codFee,
                    'woo_customer_id'          => $verifiedCustomerId,
                    'delivery_type'            => $request->delivery_type,
                    'gps_coordinates'          => $gps,
                    'total'                    => $total,
                    'tax_amount'               => $taxAmount,
                    'status'                   => $initialStatus,
                    'inventory_deducted'       => true,
                    'delivery_status'          => 'pending',
                    'payment_method'           => ($paymentMethod === 'card' && $total <= 0) ? 'wallet' : $paymentMethod,
                    'source'                   => $request->input('source', 'app'),
                    'notes'                    => $request->notes,
                    'items'                    => $enrichedItems,
                    'attribution_source'       => $metaLookup->get('_wc_order_attribution_utm_source'),
                    'attribution_media_source' => $metaLookup->get('_af_media_source'),
                    'attribution_campaign'     => $metaLookup->get('_af_campaign'),
                ]);

                if ($walletAmount > 0 && $verifiedCustomerId && ($paymentMethod === 'cod' || $total <= 0)) {
                    if (!$wallet->debit($verifiedCustomerId, $walletAmount, "خصم لطلب #{$order->id}", $order->id)) {
                        throw ValidationException::withMessages([
                            'wallet_amount' => ['رصيد المحفظة غير كافٍ'],
                        ]);
                    }
                }

                return $order;
            });
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'بيانات الطلب غير صالحة',
                'errors'  => $e->errors(),
            ], 422);
        }

        if ($order->status === 'cod' || $order->status === 'paid') {
            app(OrderLifecycleService::class)->sendSnapchatPurchaseOnce($order);

            return response()->json([
                'order_id'       => $order->id,
                'access_key'     => $order->access_key,
                'payment_method' => $order->payment_method,
                'status'         => $order->status,
            ]);
        }

        $intention = $this->createPaymobIntention($order, $request->input('return_url_base'));
        if (!$intention) {
            $order->update(['status' => 'failed']);
            app(OrderLifecycleService::class)->restoreResources($order);
            return response()->json(['message' => 'فشل التواصل مع بوابة الدفع'], 500);
        }

        return response()->json([
            'order_id'      => $order->id,
            'access_key'    => $order->access_key,
            'client_secret' => $intention['client_secret'],
            'public_key'    => config('services.paymob.public_key'),
            'amount'        => $intention['amount_cents'],
        ]);
    }

    public function customerOrders(Request $request)
    {
        $phone = (string) $request->query('phone', '');
        if ($phone === '') {
            return response()->json(['message' => 'phone required'], 422);
        }

        $this->authorizeCustomerPhone($request, $phone);

        $variants = Order::phoneVariants($phone);
        if (empty($variants)) {
            return response()->json(['message' => 'رقم الجوال غير صحيح'], 422);
        }

        $orders = Order::query()
            ->whereIn('customer_phone', $variants)
            ->where(function ($q) {
                $q->where('payment_method', '!=', 'card')
                    ->orWhereNotIn('status', ['pending', 'failed']);
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Order $o) => $this->formatOrder($o))
            ->values();

        return response()->json($orders);
    }

    public function show(Request $request, int $orderId)
    {
        $order = Order::find($orderId);
        if (!$order) {
            return response()->json(['message' => 'الطلب غير موجود'], 404);
        }

        $providedKey = (string) $request->query('key', '');
        if (empty($order->access_key) || $providedKey === '' || !hash_equals($order->access_key, $providedKey)) {
            return response()->json(['message' => 'غير مصرح بعرض هذا الطلب'], 403);
        }

        return response()->json($this->formatOrder($order));
    }

    public function status(Request $request, int $orderId)
    {
        $order = Order::with('payment')->find($orderId);
        if (!$order) {
            return response()->json(['message' => 'الطلب غير موجود'], 404);
        }

        $providedKey = (string) $request->query('key', '');
        if (empty($order->access_key) || $providedKey === '' || !hash_equals($order->access_key, $providedKey)) {
            return response()->json(['message' => 'غير مصرح بعرض حالة الطلب'], 403);
        }

        return response()->json([
            'order_id'        => $order->id,
            'status'          => $order->status,
            'delivery_status' => $order->delivery_status,
            'woo_order_id'    => $order->woo_order_id,
        ]);
    }

    public function deliveryEligibility(Request $request)
    {
        $phone = trim((string) $request->query('phone', ''));
        if ($phone === '') {
            return response()->json(['message' => 'phone required'], 422);
        }

        return response()->json(
            app(CheckoutPricingService::class)->checkFirstOrderDeliveryEligibility($phone)
        );
    }

    public function track(Request $request)
    {
        return response()->json(['message' => 'Deprecated WooCommerce endpoint'], 410);
    }

    public function publicTrack(Request $request)
    {
        $orderNumber = trim((string) $request->input('order_number', ''));
        $phone       = trim((string) $request->input('phone', ''));

        if ($orderNumber === '' || $phone === '') {
            return response()->json(['message' => 'رقم الطلب ورقم الجوال مطلوبان'], 422);
        }

        $variants = Order::phoneVariants($phone);
        if (empty($variants)) {
            return response()->json(['message' => 'رقم الجوال غير صحيح'], 422);
        }

        $orderId = (int) ltrim($orderNumber, '#');
        if ($orderId <= 0) {
            return response()->json(['message' => 'رقم الطلب غير صحيح'], 422);
        }

        $order = Order::query()
            ->where('id', $orderId)
            ->whereIn('customer_phone', $variants)
            ->first();

        if (!$order) {
            return response()->json(['message' => 'لم يتم العثور على طلب مطابق لهذه البيانات'], 404);
        }

        return response()->json($this->formatOrder($order));
    }

    public function markPaid(Request $request, $wooOrderId)
    {
        return response()->json(['message' => 'Deprecated WooCommerce endpoint'], 410);
    }

    private function formatOrder(Order $o): array
    {
        return [
            'id'              => $o->id,
            'order_number'    => $o->id,
            'status'          => $o->status,
            'delivery_status' => $o->delivery_status,
            'customer_name'   => $o->customer_name,
            'customer_phone'  => $o->customer_phone,
            'address'         => $o->address,
            'city'            => $o->city,
            'subtotal'        => (float) $o->subtotal,
            'delivery_fee'    => (float) $o->delivery_fee,
            'cod_fee'         => (float) $o->cod_fee,
            'discount'        => (float) $o->discount,
            'wallet_amount'   => (float) $o->wallet_amount,
            'total'           => (float) $o->total,
            'payment_method'  => $o->payment_method,
            'notes'           => $o->notes,
            'items'           => $o->items ?? [],
            'created_at'      => $o->created_at?->toIso8601String(),
        ];
    }

    private function respondForExistingOrder(Order $order, ?string $returnUrlBase = null)
    {
        if ($order->status !== 'pending') {
            return response()->json([
                'order_id'       => $order->id,
                'access_key'     => $order->access_key,
                'payment_method' => $order->payment_method,
                'status'         => $order->status,
            ]);
        }

        $intention = $this->createPaymobIntention($order, $returnUrlBase);
        if (!$intention) {
            return response()->json(['message' => 'فشل التواصل مع بوابة الدفع'], 500);
        }

        return response()->json([
            'order_id'      => $order->id,
            'access_key'    => $order->access_key,
            'client_secret' => $intention['client_secret'],
            'public_key'    => config('services.paymob.public_key'),
            'amount'        => $intention['amount_cents'],
        ]);
    }

    private function createPaymobIntention(Order $order, ?string $returnUrlBase = null): ?array
    {
        $amountCents = (int) round((float) $order->total * 100);
        $payload = [
            'amount'          => $amountCents,
            'currency'        => config('services.paymob.currency', 'SAR'),
            'payment_methods' => [(int) config('services.paymob.card_integration_id')],
            'items'           => [[
                'name'        => 'طلب #' . $order->id,
                'amount'      => $amountCents,
                'description' => 'طلب شراء من المخازن الاقتصادية',
                'quantity'    => 1,
            ]],
            'billing_data' => [
                'apartment'    => 'NA',
                'floor'        => 'NA',
                'building'     => 'NA',
                'postal_code'  => 'NA',
                'last_name'    => 'NA',
                'state'        => 'NA',
                'first_name'   => $order->customer_name,
                'street'       => $order->address,
                'email'        => $order->customer_email ?? "{$order->customer_phone}@customers.storeseco.com",
                'phone_number' => $order->customer_phone,
                'city'         => $order->city,
                'country'      => 'SAU',
            ],
            'customer' => [
                'first_name'   => $order->customer_name,
                'last_name'    => 'NA',
                'email'        => $order->customer_email ?? "{$order->customer_phone}@customers.storeseco.com",
                'phone_number' => $order->customer_phone,
            ],
            'extras' => ['internal_order_id' => (string) $order->id],
        ];

        if ($returnUrlBase) {
            $payload['redirection_url'] = rtrim($returnUrlBase, '/') . "/{$order->id}/{$order->access_key}";
        }

        $intentionRes = Http::timeout(30)
            ->withHeaders(['Authorization' => 'Token ' . config('services.paymob.secret_key')])
            ->post('https://ksa.paymob.com/v1/intention/', $payload);

        if (!$intentionRes->successful()) {
            Log::error('PayMob intention failed', ['body' => $intentionRes->body()]);
            return null;
        }

        $clientSecret  = $intentionRes->json()['client_secret'] ?? null;
        $paymobOrderId = (string) ($intentionRes->json()['intention_order_id'] ?? '');
        if (!$clientSecret) {
            Log::error('PayMob intention missing client_secret', ['body' => $intentionRes->body()]);
            return null;
        }

        Payment::create([
            'order_id'        => $order->id,
            'paymob_order_id' => $paymobOrderId,
            'status'          => 'pending',
            'payment_method'  => 'card',
            'amount'          => $order->total,
            'currency'        => config('services.paymob.currency', 'SAR'),
            'paymob_response' => ['client_secret_prefix' => substr($clientSecret, 0, 20)],
        ]);

        return ['client_secret' => $clientSecret, 'amount_cents' => $amountCents];
    }
}
