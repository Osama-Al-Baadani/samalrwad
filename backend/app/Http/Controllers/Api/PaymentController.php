<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\WalletTopup;
use App\Services\FcmService;
use App\Services\OrderLifecycleService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function webhook(Request $request)
    {
        $data = $request->all();
        Log::info('PayMob Webhook received', ['ip' => $request->ip(), 'order' => $data['obj']['order']['id'] ?? null]);

        try {
            $hmac = $data['hmac'] ?? null;
            $obj  = $data['obj']  ?? null;

            if (!$hmac || !is_array($obj)) {
                return response()->json(['message' => 'بيانات غير صحيحة'], 400);
            }

            if (!$this->verifyHmac($obj, (string) $hmac)) {
                Log::warning('PayMob webhook: HMAC غير صحيح', ['ip' => $request->ip()]);
                return response()->json(['message' => 'توقيع غير صحيح'], 401);
            }

            $paymobOrderId = (string) ($obj['order']['id'] ?? $obj['order'] ?? '');
            $transactionId = (string) ($obj['id'] ?? '');
            $success       = (bool) ($obj['success'] ?? false);
            $pending       = (bool) ($obj['pending'] ?? false);

            if ($paymobOrderId === '') {
                return response()->json(['message' => 'بيانات غير مكتملة'], 400);
            }

            $payment = Payment::where('paymob_order_id', $paymobOrderId)->first();
            if ($payment) {
                return $this->handleOrderPayment($payment, $transactionId, $success, $pending, $obj);
            }

            $topup = WalletTopup::where('paymob_order_id', $paymobOrderId)->first();
            if ($topup) {
                return $this->handleWalletTopup($topup, $transactionId, $success, $pending, $obj);
            }

            return response()->json(['message' => 'العملية غير موجودة'], 404);
        } catch (\Throwable $e) {
            Log::error('PayMob webhook: unhandled exception', [
                'message' => $e->getMessage(),
                'order'   => $data['obj']['order']['id'] ?? null,
            ]);
            return response()->json(['message' => 'خطأ داخلي'], 500);
        }
    }

    private function handleOrderPayment(Payment $payment, string $transactionId, bool $success, bool $pending, array $obj)
    {
        $this->handleRefundIfAny($payment, $obj);

        if ($pending) {
            return response()->json(['message' => 'قيد الانتظار']);
        }

        $expectedCents = (int) round((float) $payment->amount * 100);
        $receivedCents = (int) ($obj['amount_cents'] ?? 0);
        $expectedCurr  = strtoupper((string) ($payment->currency ?: config('services.paymob.currency', 'SAR')));
        $receivedCurr  = strtoupper((string) ($obj['currency'] ?? ''));

        if ($success && ($receivedCents !== $expectedCents || $receivedCurr !== $expectedCurr)) {
            Log::critical('PayMob webhook: amount/currency mismatch on order payment', [
                'payment_id'     => $payment->id,
                'order_id'       => $payment->order_id,
                'expected_cents' => $expectedCents,
                'received_cents' => $receivedCents,
                'expected_curr'  => $expectedCurr,
                'received_curr'  => $receivedCurr,
            ]);
            return response()->json(['message' => 'عدم تطابق المبلغ أو العملة'], 400);
        }

        $processedOrder = null;
        $finalSuccess   = false;

        $alreadyProcessed = DB::transaction(function () use (
            $payment,
            $transactionId,
            $success,
            $obj,
            &$processedOrder,
            &$finalSuccess
        ) {
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->first();
            if (!$lockedPayment || $lockedPayment->paymob_transaction_id) {
                return true;
            }

            $status = $success ? 'paid' : 'failed';
            $lockedPayment->update([
                'paymob_transaction_id' => $transactionId,
                'status'                => $status,
                'paymob_response'       => $obj,
                'error_message'         => !$success
                    ? ($obj['data']['message'] ?? 'فشل الدفع')
                    : null,
            ]);

            $order = Order::where('id', $lockedPayment->order_id)->lockForUpdate()->first();
            if ($order) {
                $processedOrder = $order;
                if ($success) {
                    $this->debitOrderWallet($order);
                    $order->update(['status' => 'paid']);
                    $finalSuccess = true;
                } else {
                    $order->update(['status' => 'failed']);
                }
            }

            return false;
        });

        if ($alreadyProcessed) {
            return response()->json(['message' => 'تم المعالجة مسبقاً']);
        }

        if ($processedOrder) {
            $lifecycle = app(OrderLifecycleService::class);
            if ($finalSuccess) {
                $lifecycle->sendSnapchatPurchaseOnce($processedOrder);
            } else {
                $lifecycle->restoreResources($processedOrder);
            }
        }

        return response()->json(['message' => 'تم']);
    }

    private function handleRefundIfAny(Payment $payment, array $obj): void
    {
        $refundedAmount = ((int) ($obj['refunded_amount_cents'] ?? 0)) / 100;
        $alreadyKnown   = (float) $payment->refunded_amount;
        if ($refundedAmount <= $alreadyKnown) {
            return;
        }

        $delta = round($refundedAmount - $alreadyKnown, 2);
        $payment->update(['refunded_amount' => $refundedAmount]);

        $order = $payment->order;
        if (!$order || !$order->customer_phone) {
            return;
        }

        $phone    = Customer::normalizePhone($order->customer_phone);
        $fcmToken = DB::table('customer_fcm_tokens')
            ->where('phone', $phone)
            ->orWhere('phone', $order->customer_phone)
            ->value('fcm_token');

        if (!$fcmToken) {
            return;
        }

        $refNumber = $order->woo_order_id ?: $order->id;
        rescue(fn () => app(FcmService::class)->sendToDevice(
            $fcmToken,
            '💸 تم استرجاع مبلغ من طلبك',
            'تم استرجاع ' . number_format($delta, 2) . " ر.س إلى وسيلة الدفع الخاصة بك من طلب #{$refNumber}.",
            ['type' => 'refund', 'route' => '/orders', 'order_id' => (string) $order->id],
        ));
    }

    private function debitOrderWallet(Order $order): void
    {
        if ((float) $order->wallet_amount <= 0 || !$order->woo_customer_id) {
            return;
        }

        $debited = app(WalletService::class)->debit(
            (int) $order->woo_customer_id,
            (float) $order->wallet_amount,
            "خصم جزئي لطلب #{$order->id}",
            $order->id
        );

        if (!$debited) {
            Log::error('[PaymentController] Wallet debit failed for a confirmed card+wallet order', [
                'order_id'    => $order->id,
                'customer_id' => $order->woo_customer_id,
                'amount'      => $order->wallet_amount,
            ]);
        }
    }

    private function handleWalletTopup(WalletTopup $topup, string $transactionId, bool $success, bool $pending, array $obj)
    {
        if ($pending) {
            return response()->json(['message' => 'قيد الانتظار']);
        }

        $expectedCents = (int) round((float) $topup->amount * 100);
        $receivedCents = (int) ($obj['amount_cents'] ?? 0);
        $expectedCurr  = strtoupper((string) config('services.paymob.currency', 'SAR'));
        $receivedCurr  = strtoupper((string) ($obj['currency'] ?? ''));

        if ($success && ($receivedCents !== $expectedCents || $receivedCurr !== $expectedCurr)) {
            Log::critical('PayMob webhook: amount/currency mismatch on wallet top-up', [
                'topup_id'       => $topup->id,
                'expected_cents' => $expectedCents,
                'received_cents' => $receivedCents,
                'expected_curr'  => $expectedCurr,
                'received_curr'  => $receivedCurr,
            ]);
            return response()->json(['message' => 'عدم تطابق المبلغ أو العملة'], 400);
        }

        $result = DB::transaction(function () use ($topup, $transactionId, $success) {
            $locked = WalletTopup::where('id', $topup->id)->lockForUpdate()->first();
            if (!$locked || $locked->paymob_transaction_id) {
                return 'already';
            }

            if ($success) {
                $credited = app(WalletService::class)->credit(
                    (int) $locked->customer_id,
                    (float) $locked->amount,
                    'شحن المحفظة عبر التطبيق',
                    $locked->id
                );

                if (!$credited) {
                    Log::error('Wallet top-up: credit call failed after a paid webhook', [
                        'topup_id' => $locked->id,
                    ]);
                    return 'credit_failed';
                }

                $locked->update([
                    'status'                => 'paid',
                    'paymob_transaction_id' => $transactionId,
                ]);
            } else {
                $locked->update([
                    'status'                => 'failed',
                    'paymob_transaction_id' => $transactionId,
                ]);
            }

            return 'ok';
        });

        if ($result === 'already') {
            return response()->json(['message' => 'تم المعالجة مسبقاً']);
        }
        if ($result === 'credit_failed') {
            return response()->json(['message' => 'فشل الإيداع'], 500);
        }

        return response()->json(['message' => 'تم']);
    }

    private function verifyHmac(array $obj, string $receivedHmac): bool
    {
        $secret = (string) config('services.paymob.hmac_secret', '');
        if ($secret === '') {
            Log::error('PayMob webhook rejected: PAYMOB_HMAC_SECRET is not configured');
            return false;
        }

        $fields = [
            'amount_cents', 'created_at', 'currency', 'error_occured',
            'has_parent_transaction', 'id', 'integration_id', 'is_3d_secure',
            'is_auth', 'is_capture', 'is_refunded', 'is_standalone_payment',
            'is_voided', 'order', 'owner', 'pending',
            'source_data.pan', 'source_data.sub_type', 'source_data.type', 'success',
        ];

        $concatenated = '';
        foreach ($fields as $field) {
            if ($field === 'order') {
                $value = is_array($obj['order'] ?? null) ? ($obj['order']['id'] ?? '') : ($obj['order'] ?? '');
            } elseif (str_contains($field, '.')) {
                [$parent, $child] = explode('.', $field);
                $value = $obj[$parent][$child] ?? '';
            } else {
                $value = $obj[$field] ?? '';
            }
            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }
            $concatenated .= $value;
        }

        $calculated = hash_hmac('sha512', $concatenated, $secret);
        return hash_equals($calculated, $receivedHmac);
    }
}
