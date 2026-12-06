<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('customer_auth_tokens', 'expires_at')) {
            Schema::table('customer_auth_tokens', function (Blueprint $table) {
                $table->timestamp('expires_at')->nullable()->index()->after('last_used_at');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'coupon_code')) {
                $table->string('coupon_code', 100)->nullable()->index()->after('discount');
            }
            if (!Schema::hasColumn('orders', 'inventory_deducted')) {
                $table->boolean('inventory_deducted')->default(false)->after('status');
            }
            if (!Schema::hasColumn('orders', 'wallet_refunded')) {
                $table->boolean('wallet_refunded')->default(false)->after('wallet_amount');
            }
        });

        if (!Schema::hasTable('wallet_transactions')) {
            Schema::create('wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('wallet_topup_id')->nullable()->index();
                $table->string('type', 20)->index(); // credit | debit | refund
                $table->decimal('amount', 10, 2);
                $table->decimal('balance_after', 10, 2);
                $table->string('note', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');

        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter(
                ['coupon_code', 'inventory_deducted', 'wallet_refunded'],
                fn (string $c) => Schema::hasColumn('orders', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        if (Schema::hasColumn('customer_auth_tokens', 'expires_at')) {
            Schema::table('customer_auth_tokens', function (Blueprint $table) {
                $table->dropColumn('expires_at');
            });
        }
    }
};
