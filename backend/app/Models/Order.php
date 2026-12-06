<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    public const COMPLETED_STATUSES = ['paid', 'cod', 'shipped', 'delivered', 'confirmed'];

    protected $fillable = [
        'idempotency_key',
        'access_key',
        'woo_order_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'address',
        'city',
        'subtotal',
        'delivery_fee',
        'discount',
        'coupon_code',
        'wallet_amount',
        'wallet_refunded',
        'cod_fee',
        'woo_customer_id',
        'delivery_type',
        'gps_coordinates',
        'total',
        'tax_amount',
        'status',
        'inventory_deducted',
        'delivery_status',
        'payment_method',
        'source',
        'notes',
        'items',
        'snapchat_purchase_sent',
        'attribution_source',
        'attribution_media_source',
        'attribution_campaign',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->access_key)) {
                $order->access_key = Str::random(32);
            }
        });
    }

    protected $casts = [
        'items'                  => 'array',
        'subtotal'               => 'decimal:2',
        'delivery_fee'           => 'decimal:2',
        'discount'               => 'decimal:2',
        'wallet_amount'          => 'decimal:2',
        'wallet_refunded'        => 'boolean',
        'cod_fee'                => 'decimal:2',
        'total'                  => 'decimal:2',
        'tax_amount'             => 'decimal:2',
        'inventory_deducted'     => 'boolean',
        'snapchat_purchase_sent' => 'boolean',
    ];

    public function payment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function getSubtotalBeforeTaxAttribute(): float
    {
        $netItems = max(0.0, (float) $this->subtotal - (float) $this->discount);
        return round($netItems - (float) $this->tax_amount, 2);
    }

    public function getMapUrlAttribute(): ?string
    {
        if (!empty($this->attributes['gps_coordinates'])) {
            return 'https://www.google.com/maps?q=' . trim($this->attributes['gps_coordinates']);
        }

        if ($this->notes && preg_match('/GPS:\s*([\d.]+),\s*([\d.]+)/', $this->notes, $m)) {
            return 'https://www.google.com/maps?q=' . $m[1] . ',' . $m[2];
        }

        return null;
    }

    /** @return string[] */
    public static function phoneVariants(string $rawPhone): array
    {
        $digits = preg_replace('/\D/', '', $rawPhone);
        $core   = preg_replace('/^(00966|966|0)/', '', $digits);

        if (strlen($core) < 9) {
            return [];
        }

        return array_values(array_unique([
            "0{$core}",
            "+966{$core}",
            "966{$core}",
            "00966{$core}",
            $core,
        ]));
    }

    public static function customerHasPreviousOrders(string $rawPhone): bool
    {
        $variants = static::phoneVariants($rawPhone);
        if (empty($variants)) {
            return false;
        }

        return static::whereIn('status', self::COMPLETED_STATUSES)
            ->whereIn('customer_phone', $variants)
            ->exists();
    }

    public static function toWooStatus(string $deliveryStatus): string
    {
        return match ($deliveryStatus) {
            'confirmed' => 'processing',
            'preparing' => 'on-hold',
            'shipped'   => 'on-hold',
            'delivered' => 'completed',
            'cancelled' => 'cancelled',
            default     => 'pending',
        };
    }

    public static function deliveryStatusOptions(): array
    {
        return [
            'pending'   => '⏳ في الانتظار',
            'confirmed' => '✅ تم التأكيد',
            'preparing' => '📦 جارٍ التحضير',
            'shipped'   => '🚚 في الطريق',
            'delivered' => '🎉 تم التسليم',
            'cancelled' => '❌ ملغي',
        ];
    }
}
