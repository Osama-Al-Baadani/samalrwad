<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function getBalance(int $customerId): float
    {
        $customer = Customer::find($customerId);
        return $customer ? (float) $customer->wallet_balance : 0.0;
    }

    public function credit(
        int $customerId,
        float $amount,
        string $note = 'شحن المحفظة',
        ?int $topupId = null,
        ?int $orderId = null
    ): bool {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return false;
        }

        return DB::transaction(function () use ($customerId, $amount, $note, $topupId, $orderId) {
            $customer = Customer::where('id', $customerId)->lockForUpdate()->first();
            if (!$customer) {
                return false;
            }

            $newBalance = round((float) $customer->wallet_balance + $amount, 2);
            $customer->update(['wallet_balance' => $newBalance]);

            WalletTransaction::create([
                'customer_id'     => $customer->id,
                'order_id'        => $orderId,
                'wallet_topup_id' => $topupId,
                'type'            => WalletTransaction::TYPE_CREDIT,
                'amount'          => $amount,
                'balance_after'   => $newBalance,
                'note'            => $note,
            ]);

            return true;
        });
    }

    public function debit(
        int $customerId,
        float $amount,
        string $note = 'خصم لطلب شراء',
        ?int $orderId = null
    ): bool {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return false;
        }

        return DB::transaction(function () use ($customerId, $amount, $note, $orderId) {
            $customer = Customer::where('id', $customerId)->lockForUpdate()->first();
            if (!$customer || (float) $customer->wallet_balance < $amount) {
                return false;
            }

            $newBalance = round((float) $customer->wallet_balance - $amount, 2);
            $customer->update(['wallet_balance' => $newBalance]);

            WalletTransaction::create([
                'customer_id'   => $customer->id,
                'order_id'      => $orderId,
                'type'          => WalletTransaction::TYPE_DEBIT,
                'amount'        => $amount,
                'balance_after' => $newBalance,
                'note'          => $note,
            ]);

            return true;
        });
    }

    public function refund(
        int $customerId,
        float $amount,
        string $note = 'استرداد مبلغ طلب ملغي',
        ?int $orderId = null
    ): bool {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return false;
        }

        return DB::transaction(function () use ($customerId, $amount, $note, $orderId) {
            $customer = Customer::where('id', $customerId)->lockForUpdate()->first();
            if (!$customer) {
                return false;
            }

            $newBalance = round((float) $customer->wallet_balance + $amount, 2);
            $customer->update(['wallet_balance' => $newBalance]);

            WalletTransaction::create([
                'customer_id'   => $customer->id,
                'order_id'      => $orderId,
                'type'          => WalletTransaction::TYPE_REFUND,
                'amount'        => $amount,
                'balance_after' => $newBalance,
                'note'          => $note,
            ]);

            return true;
        });
    }
}
