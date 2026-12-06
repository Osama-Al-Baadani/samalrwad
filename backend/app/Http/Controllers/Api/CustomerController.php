<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AuthorizesCustomer;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerAuthToken;
use App\Models\Order;
use App\Models\WalletTransaction;
use App\Models\WelcomeOfferClaim;
use App\Services\CheckoutPricingService;
use App\Services\OrderLifecycleService;
use App\Services\WalletService;
use App\Services\WooCommerceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    use AuthorizesCustomer;

    public function login(Request $request)
    {
        $request->validate([
            'phone'    => 'required|string|max:30',
            'password' => 'required|string|max:128',
        ]);

        $phone    = Customer::normalizePhone($request->phone);
        $customer = Customer::where('phone', $phone)->where('is_active', true)->first();

        if (!$customer || empty($customer->password) || !Hash::check($request->password, $customer->password)) {
            return response()->json(['message' => 'رقم الجوال أو كلمة المرور غير صحيحة'], 401);
        }

        $token = CustomerAuthToken::issue($customer->id, $customer->phone);

        return response()->json($customer->toApiArray($token));
    }

    public function logout(Request $request)
    {
        $revoked = CustomerAuthToken::revoke($request->bearerToken());
        return response()->json(['ok' => true, 'revoked' => $revoked]);
    }

    public function findByPhone(Request $request)
    {
        $phone = trim((string) $request->query('phone', ''));
        if ($phone === '') {
            return response()->json(['message' => 'phone required'], 422);
        }

        $variants = Order::phoneVariants($phone);
        if (empty($variants)) {
            return response()->json(['message' => 'رقم الجوال غير صحيح'], 422);
        }

        $normalized = Customer::normalizePhone($phone);
        $hasOrders  = Order::customerHasPreviousOrders($normalized);

        $customer = Customer::where('phone', $normalized)->first();
        if ($customer) {
            $verifiedId = CustomerAuthToken::resolve($request->bearerToken());
            if ($verifiedId !== null && $verifiedId === (int) $customer->id) {
                $data                        = $customer->toApiArray();
                $data['has_previous_orders'] = $hasOrders;
                return response()->json($data);
            }

            return response()->json([
                'id'                  => $customer->id,
                'exists'              => true,
                'has_previous_orders' => $hasOrders,
            ]);
        }

        if ($hasOrders) {
            return response()->json(['has_previous_orders' => true]);
        }

        return response()->json(null);
    }

    public function createCustomer(Request $request)
    {
        $request->validate([
            'phone'      => 'required|string|max:30',
            'first_name' => 'nullable|string|max:150',
            'last_name'  => 'nullable|string|max:150',
            'email'      => 'nullable|email|max:255',
            'password'   => 'nullable|string|min:6|max:100',
        ]);

        $phone = Customer::normalizePhone($request->phone);
        if (!preg_match('/^05\d{8}$/', $phone)) {
            return response()->json(['message' => 'رقم الجوال غير صحيح'], 422);
        }

        if (Customer::where('phone', $phone)->exists()) {
            return response()->json(['message' => 'رقم الجوال مسجل مسبقاً'], 409);
        }

        $customer = Customer::create([
            'phone'      => $phone,
            'first_name' => (string) $request->input('first_name', $request->input('billing.first_name', '')),
            'last_name'  => (string) $request->input('last_name', $request->input('billing.last_name', '')),
            'email'      => $request->input('email') ?: "{$phone}@customers.storeseco.com",
            'password'   => $request->input('password'),
            'is_active'  => true,
        ]);

        $token = CustomerAuthToken::issue($customer->id, $phone);

        return response()->json($customer->toApiArray($token, empty($customer->first_name)), 201);
    }

    public function updateCustomer(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);

        $request->validate([
            'first_name' => 'nullable|string|max:150',
            'last_name'  => 'nullable|string|max:150',
            'email'      => 'nullable|email|max:255',
        ]);

        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json(['message' => 'العميل غير موجود'], 404);
        }

        $updates = [];
        if ($request->has('first_name')) {
            $updates['first_name'] = (string) $request->input('first_name');
        } elseif ($request->has('billing.first_name')) {
            $updates['first_name'] = (string) $request->input('billing.first_name');
        }
        if ($request->has('last_name')) {
            $updates['last_name'] = (string) $request->input('last_name');
        }
        if ($request->filled('email')) {
            $updates['email'] = (string) $request->input('email');
        }

        if (!empty($updates)) {
            $customer->update($updates);
        }

        return response()->json($customer->fresh()->toApiArray());
    }

    public function getCustomer(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);

        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json(['message' => 'العميل غير موجود'], 404);
        }

        return response()->json($customer->toApiArray());
    }

    public function walletBalance(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);

        $customer = Customer::find($id);
        return response()->json([
            'customer_id' => $id,
            'balance'     => $customer ? (float) $customer->wallet_balance : 0.0,
            'currency'    => 'SAR',
        ]);
    }

    public function walletTransactions(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);

        $txns = WalletTransaction::where('customer_id', $id)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (WalletTransaction $t) => [
                'id'            => $t->id,
                'type'          => $t->type,
                'amount'        => (float) $t->amount,
                'balance_after' => (float) $t->balance_after,
                'order_id'      => $t->order_id,
                'note'          => $t->note,
                'created_at'    => $t->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json($txns);
    }

    public function walletCredit(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);
        return response()->json(['message' => 'يرجى استخدام بوابة شحن المحفظة المباشرة'], 422);
    }

    public function walletDebit(Request $request, int $id)
    {
        $this->authorizeCustomer($request, $id);
        return response()->json(['message' => 'يتم خصم المحفظة تلقائياً عند إنشاء الطلب'], 422);
    }

    public function saveFcmToken(Request $request)
    {
        $request->validate([
            'phone'     => 'required|string|max:30',
            'fcm_token' => 'nullable|string|max:500',
            'token'     => 'nullable|string|max:500',
        ]);

        $phone = Customer::normalizePhone($request->phone);
        $this->authorizeCustomerPhone($request, $phone);

        $fcmToken = $request->input('fcm_token') ?: $request->input('token');
        if (!$fcmToken) {
            return response()->json(['message' => 'fcm_token required'], 422);
        }

        DB::table('customer_fcm_tokens')->updateOrInsert(
            ['phone' => $phone],
            [
                'fcm_token'  => $fcmToken,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function createOrder(Request $request)
    {
        $lineItems = $request->input('line_items', []);
        if (empty($lineItems) || !is_array($lineItems)) {
            return response()->json(['message' => 'السلة فارغة'], 422);
        }

        $idempotencyKey = $request->input('idempotency_key');
        if ($idempotencyKey) {
            $existing = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return response()->json([
                    'id'         => $existing->id,
                    'number'     => (string) $existing->id,
                    'access_key' => $existing->access_key,
                    'status'     => in_array($existing->status, ['cod', 'paid'], true) ? 'processing' : $existing->status,
                    'total'      => (string) $existing->total,
                    'line_items' => $existing->items ?? [],
                ], 200);
            }
        }

        $settings      = AppSetting::current();
        $paymentMethod = $request->input('payment_method', 'cod') === 'card' ? 'card' : 'cod';
        if ($paymentMethod === 'cod' && !$settings->cod_enabled) {
            return response()->json(['message' => 'الدفع عند الاستلام غير متاح حالياً'], 422);
        }

        $rawPhone        = (string) $request->input('billing.phone', '');
        $normalizedPhone = Customer::normalizePhone($rawPhone);
        $city            = (string) $request->input('billing.city', '');
        $customerId      = $this->verifiedCustomerId($request, $request->input('customer_id'));

        $pricing = app(CheckoutPricingService::class);
        $wallet  = app(WalletService::class);

        try {
            $order = DB::transaction(function () use (
                $request,
                $idempotencyKey,
                $lineItems,
                $settings,
                $paymentMethod,
                $normalizedPhone,
                $rawPhone,
                $city,
                $customerId,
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
                    $lineItems,
                    $settings,
                    $normalizedPhone,
                    $customerId
                );

                $subtotal         = $priced['subtotal'];
                $items            = $priced['items'];
                $productIds       = $priced['product_ids'];
                $itemSubtotals    = $priced['item_subtotals'];
                $lockedProducts   = $priced['locked_products'];
                $lockedVariations = $priced['locked_variations'];

                $deliveryFee = $pricing->resolveDeliveryFee(
                    $settings,
                    $city,
                    $subtotal,
                    $normalizedPhone,
                    $request->filled('lat') ? (float) $request->input('lat') : null,
                    $request->filled('lng') ? (float) $request->input('lng') : null
                );

                $discount      = 0.0;
                $couponCode    = $request->input('coupon_lines.0.code');
                $appliedCoupon = null;

                if ($couponCode) {
                    $eval = Coupon::evaluate(
                        (string) $couponCode,
                        $subtotal,
                        $productIds,
                        $itemSubtotals,
                        lockRow: true
                    );
                    if (!$eval['valid']) {
                        throw ValidationException::withMessages([
                            'coupon' => [$eval['message'] ?? 'كود الخصم غير صالح'],
                        ]);
                    }
                    $discount = (float) $eval['data']['discount_amount'];
                    if (!empty($eval['data']['free_shipping'])) {
                        $deliveryFee = 0.0;
                    }
                    $appliedCoupon = $eval['coupon'] ?? null;
                }

                $codFee              = ($paymentMethod === 'cod' && $settings->cod_fee_enabled) ? (float) $settings->cod_fee_amount : 0.0;
                $payableBeforeWallet = max(0.0, round($subtotal + $deliveryFee + $codFee - $discount, 2));
                $walletAmount        = 0.0;

                if ($customerId && $request->filled('wallet_amount')) {
                    $lockedCustomer = Customer::where('id', $customerId)->lockForUpdate()->first();
                    $realBal        = $lockedCustomer ? (float) $lockedCustomer->wallet_balance : 0.0;
                    $walletAmount   = round(max(0.0, min((float) $request->wallet_amount, $realBal, $payableBeforeWallet)), 2);
                }

                $total     = max(0.0, round($payableBeforeWallet - $walletAmount, 2));
                $taxAmount = $pricing->calculateVatAfterDiscount($subtotal, $discount);

                if ($appliedCoupon) {
                    $appliedCoupon->increment('usage_count');
                }

                if ($priced['welcome_gift_claimed'] && $normalizedPhone !== '') {
                    WelcomeOfferClaim::firstOrCreate(
                        ['phone' => $normalizedPhone],
                        ['coupon_code' => 'GIFT']
                    );
                }

                foreach ($items as $item) {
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

                $initialStatus = $paymentMethod === 'cod' ? 'cod' : ($total <= 0 ? 'paid' : 'pending');

                $order = Order::create([
                    'idempotency_key'    => $idempotencyKey,
                    'customer_name'      => (string) $request->input('billing.first_name', 'عميل'),
                    'customer_phone'     => $normalizedPhone ?: $rawPhone,
                    'customer_email'     => $request->input('billing.email'),
                    'address'            => (string) $request->input('billing.address_1', ''),
                    'city'               => $city,
                    'subtotal'           => $subtotal,
                    'delivery_fee'       => $deliveryFee,
                    'discount'           => $discount,
                    'coupon_code'        => $appliedCoupon?->code,
                    'wallet_amount'      => $walletAmount,
                    'cod_fee'            => $codFee,
                    'woo_customer_id'    => $customerId,
                    'total'              => $total,
                    'tax_amount'         => $taxAmount,
                    'status'             => $initialStatus,
                    'inventory_deducted' => true,
                    'delivery_status'    => 'pending',
                    'payment_method'     => ($paymentMethod === 'card' && $total <= 0) ? 'wallet' : $paymentMethod,
                    'source'             => 'app',
                    'notes'              => $request->input('customer_note'),
                    'items'              => $items,
                ]);

                if ($walletAmount > 0 && $customerId && ($paymentMethod === 'cod' || $total <= 0)) {
                    if (!$wallet->debit($customerId, $walletAmount, "خصم لطلب #{$order->id}", $order->id)) {
                        throw ValidationException::withMessages([
                            'wallet_amount' => ['تعذر الخصم من المحفظة'],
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

        if (in_array($order->status, ['cod', 'paid'], true)) {
            app(OrderLifecycleService::class)->sendSnapchatPurchaseOnce($order);
        }

        return response()->json([
            'id'         => $order->id,
            'number'     => (string) $order->id,
            'access_key' => $order->access_key,
            'status'     => in_array($order->status, ['cod', 'paid'], true) ? 'processing' : 'pending',
            'total'      => (string) $order->total,
            'line_items' => $order->items ?? [],
        ], 201);
    }

    public function getOrders(Request $request)
    {
        $customerId = (int) $request->query('customer', 0);
        if ($customerId <= 0) {
            return response()->json(['message' => 'customer required'], 422);
        }

        $this->authorizeCustomer($request, $customerId);

        $customer = Customer::find($customerId);
        $variants = $customer && $customer->phone ? Order::phoneVariants($customer->phone) : [];

        $orders = Order::query()
            ->where(function ($q) use ($customerId, $variants) {
                $q->where('woo_customer_id', $customerId);
                if (!empty($variants)) {
                    $q->orWhereIn('customer_phone', $variants);
                }
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Order $o) => [
                'id'              => $o->id,
                'number'          => (string) $o->id,
                'order_number'    => $o->id,
                'status'          => $o->status,
                'delivery_status' => $o->delivery_status,
                'total'           => (string) $o->total,
                'date_created'    => $o->created_at?->toIso8601String(),
                'created_at'      => $o->created_at?->toIso8601String(),
                'payment_method'  => $o->payment_method,
                'items'           => $o->items ?? [],
                'line_items'      => $o->items ?? [],
            ])
            ->values();

        return response()->json($orders);
    }

    public function validateCoupon(Request $request)
    {
        $code = (string) $request->query('code', '');
        if ($code === '') {
            return response()->json(['message' => 'code required'], 422);
        }

        $subtotal = (float) $request->query('subtotal', 0);
        $woo      = app(WooCommerceService::class);
        $coupon   = $woo->validateCoupon($code, $subtotal);

        return response()->json($coupon ? [$coupon] : [], 200);
    }

    public function welcomeOffer()
    {
        $s = AppSetting::current();
        if (!$s->welcome_offer_active) {
            return response()->json(['active' => false]);
        }

        return response()->json([
            'active'            => true,
            'type'              => $s->welcome_offer_type,
            'discount_percent'  => $s->welcome_offer_discount_percent,
            'discount_amount'   => $s->welcome_offer_discount_amount,
            'min_order'         => $s->welcome_offer_discount_min_order,
            'expiry_days'       => $s->welcome_offer_expiry_days,
            'gift_product_id'   => $s->welcome_offer_gift_product_id,
            'gift_product_name' => $s->welcome_offer_gift_product_name,
            'gift_image'        => $s->welcome_offer_gift_image,
        ]);
    }

    public function generateWelcomeCoupon(Request $request)
    {
        $s = AppSetting::current();
        if (!$s->welcome_offer_active || !in_array($s->welcome_offer_type, ['discount', 'fixed_discount'], true)) {
            return response()->json(['message' => 'العرض الترحيبي غير مفعل حالياً'], 422);
        }

        $request->validate(['phone' => 'required|string|max:20']);
        $digits = Customer::normalizePhone($request->phone);

        if (!preg_match('/^05\d{8}$/', $digits)) {
            return response()->json(['message' => 'رقم الجوال غير صحيح'], 422);
        }
        $this->authorizeCustomerPhone($request, $digits);

        if (Order::customerHasPreviousOrders($digits)) {
            return response()->json(['message' => 'عرض الترحيب مخصص للطلب الأول فقط'], 409);
        }

        if (WelcomeOfferClaim::where('phone', $digits)->exists()) {
            return response()->json([
                'message' => 'تم استخدام عرض الترحيب مسبقاً لهذا الرقم',
            ], 409);
        }

        $isFixed   = $s->welcome_offer_type === 'fixed_discount';
        $code      = 'WELCOME-' . strtoupper(Str::random(8));
        $expiresAt = now()->addDays((int) ($s->welcome_offer_expiry_days ?: 3));
        $amount    = (float) ($isFixed ? $s->welcome_offer_discount_amount : $s->welcome_offer_discount_percent);

        try {
            DB::transaction(function () use ($digits, $code, $isFixed, $amount, $s, $expiresAt) {
                WelcomeOfferClaim::create(['phone' => $digits, 'coupon_code' => $code]);
                Coupon::create([
                    'code'           => $code,
                    'description'    => 'كوبون عرض الترحيب لرقم ' . $digits,
                    'type'           => $isFixed ? 'fixed' : 'percent',
                    'amount'         => $amount,
                    'minimum_amount' => (float) $s->welcome_offer_discount_min_order,
                    'usage_limit'    => 1,
                    'expires_at'     => $expiresAt,
                    'is_active'      => true,
                ]);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json([
                'message' => 'تم استخدام عرض الترحيب مسبقاً لهذا الرقم',
            ], 409);
        }

        return response()->json([
            'code'          => $code,
            'discount_type' => $isFixed ? 'fixed_cart' : 'percent',
            'amount'        => $amount,
            'expires_at'    => $expiresAt->format('Y-m-d'),
            'min_order'     => $s->welcome_offer_discount_min_order,
        ]);
    }
}
