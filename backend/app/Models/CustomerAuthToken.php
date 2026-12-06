<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CustomerAuthToken extends Model
{
    public const TTL_DAYS = 30;

    protected $fillable = [
        'token',
        'customer_id',
        'phone',
        'last_used_at',
        'expires_at',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'expires_at'   => 'datetime',
    ];

    public static function issue(int $customerId, ?string $phone): string
    {
        $plain           = Str::random(64);
        $normalizedPhone = $phone ? Customer::normalizePhone($phone) : null;

        static::create([
            'token'        => hash('sha256', $plain),
            'customer_id'  => $customerId,
            'phone'        => $normalizedPhone,
            'last_used_at' => now(),
            'expires_at'   => now()->addDays(self::TTL_DAYS),
        ]);

        return $plain;
    }

    public static function findValid(?string $plainToken): ?self
    {
        if (!$plainToken || trim($plainToken) === '') {
            return null;
        }

        $hashed = hash('sha256', $plainToken);
        $row    = static::where('token', $hashed)->first();

        if (!$row) {
            $legacy = static::where('token', $plainToken)->first();
            if ($legacy) {
                $legacy->update([
                    'token'      => $hashed,
                    'expires_at' => $legacy->expires_at ?? now()->addDays(self::TTL_DAYS),
                ]);
                $row = $legacy;
            }
        }

        if (!$row) {
            return null;
        }

        if ($row->expires_at !== null && $row->expires_at->isPast()) {
            $row->delete();
            return null;
        }

        if ($row->last_used_at === null || $row->last_used_at->lt(now()->subMinutes(5))) {
            $row->updateQuietly(['last_used_at' => now()]);
        }

        return $row;
    }

    public static function resolve(?string $token): ?int
    {
        $row = static::findValid($token);
        return $row ? (int) $row->customer_id : null;
    }

    public static function revoke(?string $plainToken): bool
    {
        if (!$plainToken) {
            return false;
        }

        $hashed = hash('sha256', $plainToken);

        return static::where('token', $hashed)
            ->orWhere('token', $plainToken)
            ->delete() > 0;
    }
}
