<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductQtyLimit;
use App\Models\ProductVariation;
use App\Models\WelcomeOfferClaim;
use Illuminate\Validation\ValidationException;

class CheckoutPricingService
{
    private const CITY_ALIASES = [
        'riyadh'     => 'الرياض',
        'ar riyadh'  => 'الرياض',
        'al riyadh'  => 'الرياض',
        'jeddah'     => 'جدة',
        'jiddah'     => 'جدة',
        'mecca'      => 'مكة المكرمة',
        'makkah'     => 'مكة المكرمة',
        'medina'     => 'المدينة المنورة',
        'madinah'    => 'المدينة المنورة',
        'al madinah' => 'المدينة المنورة',
        'dammam'     => 'الدمام',
        'khobar'     => 'الخبر',
        'al khobar'  => 'الخبر',
        'dhahran'    => 'الظهران',
        'taif'       => 'الطائف',
        'tabuk'      => 'تبوك',
        'buraydah'   => 'بريدة',
        'abha'       => 'أبها',
        'hail'       => 'حائل',
        'jazan'      => 'جازان',
        'najran'     => 'نجران',
        'al kharj'   => 'الخرج',
        'diriyah'    => 'الدرعية',
        'ad diriyah' => 'الدرعية',
    ];

    public function validateAndPriceItems(
        array $rawItems,
        AppSetting $settings,
        string $customerPhone,
        ?int $verifiedCustomerId = null
    ): array {
        $mergedLines  = [];
        $totalQtyById = [];
        $variationIds = [];

        foreach ($rawItems as $reqItem) {
            $pid = (int) ($reqItem['id'] ?? $reqItem['product_id'] ?? 0);
            $vid = !empty($reqItem['variation_id']) ? (int) $reqItem['variation_id'] : null;
            $qty = max(1, (int) ($reqItem['quantity'] ?? 1));

            if ($pid <= 0) {
                $this->fail('أحد المنتجات في السلة غير صالح');
            }

            $key = $vid ? "{$pid}:{$vid}" : (string) $pid;
            if (!isset($mergedLines[$key])) {
                $mergedLines[$key] = ['id' => $pid, 'variation_id' => $vid, 'quantity' => 0];
            }
            $mergedLines[$key]['quantity'] += $qty;
            $totalQtyById[$pid] = ($totalQtyById[$pid] ?? 0) + $qty;

            if ($vid) {
                $variationIds[] = $vid;
            }
        }

        $productIds = array_values(array_unique(array_keys($totalQtyById)));
        sort($productIds);

        $lockedProducts = Product::whereIn('id', $productIds)
            ->where('status', 'publish')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $lockedVariations = collect();
        if (!empty($variationIds)) {
            $uniqueVarIds = array_values(array_unique($variationIds));
            sort($uniqueVarIds);
            $lockedVariations = ProductVariation::whereIn('id', $uniqueVarIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
        }

        $qtyLimits = ProductQtyLimit::whereIn('woo_product_id', $productIds)
            ->pluck('max_qty', 'woo_product_id')
            ->all();
        $defaultMaxQty = max(1, (int) ($settings->default_max_qty ?? 10));

        foreach ($totalQtyById as $pid => $totalQty) {
            $product = $lockedProducts->get($pid);
            if (!$product) {
                $this->fail('أحد المنتجات في سلتك لم يعد متوفراً حالياً');
            }

            $limit = isset($qtyLimits[$pid]) ? (int) $qtyLimits[$pid] : $defaultMaxQty;
            if ($totalQty > $limit) {
                $this->fail("الحد الأقصى للطلب من «{$product->name}» هو {$limit} قطع");
            }
        }

        $cartGiftId    = ($settings->gift_enabled && (int) $settings->gift_product_id > 0)
            ? (int) $settings->gift_product_id
            : null;
        $welcomeGiftId = ($settings->welcome_offer_active
            && $settings->welcome_offer_type === 'gift'
            && (int) $settings->welcome_offer_gift_product_id > 0)
            ? (int) $settings->welcome_offer_gift_product_id
            : null;

        $paidSubtotal = 0.0;
        foreach ($mergedLines as $line) {
            $pid = $line['id'];
            if ($pid === $cartGiftId || $pid === $welcomeGiftId) {
                continue;
            }
            $product   = $lockedProducts->get($pid);
            $variation = $line['variation_id'] ? $lockedVariations->get($line['variation_id']) : null;
            $unitPrice = $variation ? (float) $variation->price : (float) $product->price;
            $paidSubtotal += $unitPrice * $line['quantity'];
        }

        $normalizedPhone     = Customer::normalizePhone($customerPhone);
        $canClaimWelcomeGift = false;
        if ($welcomeGiftId !== null && isset($totalQtyById[$welcomeGiftId])) {
            $hasPriorOrders      = Order::customerHasPreviousOrders($normalizedPhone);
            $alreadyClaimed      = $normalizedPhone !== '' && WelcomeOfferClaim::where('phone', $normalizedPhone)->exists();
            $canClaimWelcomeGift = $verifiedCustomerId !== null && !$hasPriorOrders && !$alreadyClaimed;
        }

        $subtotal           = 0.0;
        $enrichedItems      = [];
        $itemSubtotals      = [];
        $welcomeGiftClaimed = false;

        foreach ($mergedLines as $line) {
            $pid       = $line['id'];
            $vid       = $line['variation_id'];
            $qty       = $line['quantity'];
            $product   = $lockedProducts->get($pid);
            $variation = null;

            if ($vid !== null) {
                $variation = $lockedVariations->get($vid);
                if (!$variation || (int) $variation->product_id !== $product->id) {
                    $this->fail("الخيار المحدد للمنتج «{$product->name}» غير صالح");
                }
                if ($variation->stock_status === 'outofstock') {
                    $this->fail("الخيار المحدد للمنتج «{$product->name}» غير متوفر حالياً");
                }
                if ($variation->stock_quantity !== null && $variation->stock_quantity < $qty) {
                    $this->fail("الكمية المطلوبة من «{$product->name}» تتجاوز المتوفر ({$variation->stock_quantity})");
                }
            } else {
                if ($product->stock_status === 'outofstock') {
                    $this->fail("المنتج «{$product->name}» غير متوفر حالياً");
                }
                if ($product->manage_stock && $product->stock_quantity !== null && $product->stock_quantity < $qty) {
                    $this->fail("الكمية المطلوبة من «{$product->name}» تتجاوز المتوفر ({$product->stock_quantity})");
                }
            }

            $unitPrice = $variation ? (float) $variation->price : (float) $product->price;
            $isGift    = false;

            if ($cartGiftId !== null && $pid === $cartGiftId) {
                if ($paidSubtotal >= (float) $settings->gift_min_amount && $qty === 1) {
                    $unitPrice = 0.0;
                    $isGift    = true;
                } elseif ($unitPrice <= 0) {
                    $minFmt = number_format((float) $settings->gift_min_amount, 2);
                    $this->fail("الهدية المجانية متاحة فقط للطلبات بقيمة {$minFmt} ر.س أو أكثر (قطعة واحدة)");
                }
            }

            if (!$isGift && $welcomeGiftId !== null && $pid === $welcomeGiftId) {
                if ($canClaimWelcomeGift && $qty === 1) {
                    $unitPrice          = 0.0;
                    $isGift             = true;
                    $welcomeGiftClaimed = true;
                } elseif ($unitPrice <= 0) {
                    $this->fail('هدية الترحيب متاحة مرة واحدة فقط للعملاء الجدد بعد تسجيل الدخول');
                }
            }

            if (!$isGift && $unitPrice <= 0) {
                $this->fail("المنتج «{$product->name}» غير متاح للشراء حالياً");
            }

            $lineTotal           = round($unitPrice * $qty, 2);
            $subtotal            = round($subtotal + $lineTotal, 2);
            $itemSubtotals[$pid] = round(($itemSubtotals[$pid] ?? 0.0) + $lineTotal, 2);

            $enrichedItems[] = [
                'id'           => $product->id,
                'variation_id' => $variation?->id,
                'name'         => $product->name,
                'sku'          => $variation?->sku ?: $product->sku,
                'image'        => $variation?->image_url ?: $product->primary_image_url,
                'quantity'     => $qty,
                'price'        => $unitPrice,
                'bundle_qty'   => $product->bundle_qty,
                'is_gift'      => $isGift,
            ];
        }

        if ($settings->min_order_value > 0 && $subtotal < (float) $settings->min_order_value) {
            $this->fail('الحد الأدنى للطلب هو ' . number_format((float) $settings->min_order_value, 2) . ' ر.س');
        }

        return [
            'items'                => $enrichedItems,
            'product_ids'          => $productIds,
            'item_subtotals'       => $itemSubtotals,
            'subtotal'             => $subtotal,
            'welcome_gift_claimed' => $welcomeGiftClaimed,
            'locked_products'      => $lockedProducts,
            'locked_variations'    => $lockedVariations,
        ];
    }

    public function resolveDeliveryFee(
        AppSetting $settings,
        string $city,
        float $subtotal,
        string $customerPhone,
        ?float $lat = null,
        ?float $lng = null
    ): float {
        if ($settings->free_delivery_near_branch_enabled && $lat !== null && $lng !== null) {
            $distanceKm = $this->haversineKm(
                $lat,
                $lng,
                (float) ($settings->branch_lat ?? 24.598000),
                (float) ($settings->branch_lng ?? 46.639308)
            );

            if ($distanceKm <= (float) ($settings->free_delivery_radius_km ?? 5.0)) {
                if ($settings->near_branch_free_threshold !== null && $subtotal >= (float) $settings->near_branch_free_threshold) {
                    return 0.0;
                }
                return max(0.0, (float) ($settings->near_branch_delivery_fee ?? 0.0));
            }
        }

        $zone = $this->findZoneForCity($city);
        if ($zone) {
            if ($zone->isPromoActive()) {
                if ($zone->promo_type === 'schedule') {
                    return 0.0;
                }
                if ($zone->promo_type === 'first_order' && !Order::customerHasPreviousOrders($customerPhone)) {
                    return 0.0;
                }
            }

            if ($zone->free_threshold > 0 && $subtotal >= (float) $zone->free_threshold) {
                return 0.0;
            }

            return max(0.0, (float) $zone->base_fee);
        }

        $threshold = (float) ($settings->free_shipping_threshold ?? 0.0);
        if ($threshold > 0 && $subtotal >= $threshold) {
            return 0.0;
        }

        return max(0.0, (float) ($settings->delivery_fee ?? 0.0));
    }

    public function checkFirstOrderDeliveryEligibility(string $phone): array
    {
        $hasFirstOrderPromo = DeliveryZone::where('is_active', true)
            ->where('promo_active', true)
            ->where('promo_type', 'first_order')
            ->exists();

        if (!$hasFirstOrderPromo) {
            return ['eligible' => false, 'is_first_order' => false, 'remaining' => 0];
        }

        $variants = Order::phoneVariants($phone);
        if (empty($variants)) {
            return ['eligible' => false, 'is_first_order' => false, 'remaining' => 0];
        }

        $isFirstOrder = !Order::customerHasPreviousOrders($phone);

        return [
            'eligible'       => $isFirstOrder,
            'is_first_order' => $isFirstOrder,
            'remaining'      => $isFirstOrder ? 1 : 0,
        ];
    }

    public function calculateVatAfterDiscount(float $subtotal, float $discount): float
    {
        $netTaxable = max(0.0, round($subtotal - $discount, 2));
        return round($netTaxable * 15 / 115, 2);
    }

    public function canonicalCity(string $city): string
    {
        $c   = trim(preg_replace('/\s+/u', ' ', $city));
        $c   = preg_replace('/^(منطقة|محافظة|مدينة)\s+/u', '', $c);
        $key = strtolower(str_replace(['-', "'"], [' ', ''], $c));

        return self::CITY_ALIASES[$key] ?? $c;
    }

    private function findZoneForCity(string $city): ?DeliveryZone
    {
        $target = $this->canonicalCity($city);
        if ($target === '') {
            return null;
        }

        $zones = DeliveryZone::where('is_active', true)->orderBy('sort_order')->get();
        foreach ($zones as $zone) {
            foreach ($zone->cities ?? [] as $zoneCity) {
                if ($this->canonicalCity((string) $zoneCity) === $target) {
                    return $zone;
                }
            }
        }

        return null;
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['items' => [$message]]);
    }
}
