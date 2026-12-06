<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    public const TYPE_CREDIT = 'credit';
    public const TYPE_DEBIT  = 'debit';
    public const TYPE_REFUND = 'refund';

    protected $fillable = [
        'customer_id',
        'order_id',
        'wallet_topup_id',
        'type',
        'amount',
        'balance_after',
        'note',
    ];

    protected $casts = [
        'customer_id'     => 'integer',
        'order_id'        => 'integer',
        'wallet_topup_id' => 'integer',
        'amount'          => 'decimal:2',
        'balance_after'   => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
