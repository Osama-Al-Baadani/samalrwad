<?php

namespace App\Console\Commands;

use App\Models\CustomerAuthToken;
use App\Models\Order;
use App\Models\PhoneOtp;
use App\Services\OrderLifecycleService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CleanupExpiredAuthAndPendingOrders extends Command
{
    protected $signature = 'app:cleanup-expired {--pending-minutes=45 : Expire unpaid card orders older than this many minutes}';
    protected $description = 'Releases stock/coupons from abandoned pending card orders and prunes expired OTPs & auth tokens';

    public function handle(OrderLifecycleService $lifecycle): int
    {
        $minutes = max(15, (int) $this->option('pending-minutes'));

        $staleOrders = Order::where('status', 'pending')
            ->where('payment_method', 'card')
            ->where('inventory_deducted', true)
            ->where('created_at', '<=', now()->subMinutes($minutes))
            ->limit(100)
            ->get();

        $expiredCount = 0;
        foreach ($staleOrders as $order) {
            $order->update(['status' => 'failed']);
            $lifecycle->restoreResources($order);
            $expiredCount++;
        }

        $prunedOtps   = PhoneOtp::where('expires_at', '<', now()->subDays(7))->delete();
        $prunedTokens = CustomerAuthToken::whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->delete();

        Log::info('[CleanupExpired] completed', [
            'expired_orders' => $expiredCount,
            'pruned_otps'    => $prunedOtps,
            'pruned_tokens'  => $prunedTokens,
        ]);

        $this->info("Expired {$expiredCount} stale order(s), pruned {$prunedOtps} OTP(s) and {$prunedTokens} token(s).");

        return self::SUCCESS;
    }
}
