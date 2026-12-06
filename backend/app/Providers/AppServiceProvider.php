<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Models\Banner;
use App\Models\BrandSetting;
use App\Models\BrowseSection;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DeliveryZone;
use App\Models\Faq;
use App\Models\HomeDepartment;
use App\Models\HomeSection;
use App\Models\HomeSectionBanner;
use App\Models\OfferPage;
use App\Models\Policy;
use App\Models\Product;
use App\Models\ProductQtyLimit;
use App\Models\ProductVariation;
use App\Models\Tag;
use App\Support\StorefrontCache;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        FilamentTimezone::set('Asia/Riyadh');

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Always base public storage URLs on configured APP_URL rather than
        // request()->getSchemeAndHttpHost(), preventing internal server calls
        // from poisoning cached catalog image URLs.
        $configuredAppUrl = rtrim((string) config('app.url', ''), '/');
        if ($configuredAppUrl !== '') {
            config([
                'filesystems.disks.public.url' => $configuredAppUrl . '/storage',
            ]);
        }

        $this->configureRateLimiters();

        $previewMimes = config('livewire.temporary_file_upload.preview_mimes', []);
        config([
            'livewire.temporary_file_upload.preview_mimes' => array_values(array_unique(array_merge(
                is_array($previewMimes) ? $previewMimes : [],
                ['avif', 'jfif', 'webp', 'svg', 'heic', 'heif'],
            ))),
        ]);

        $storefrontModels = [
            Product::class,
            ProductVariation::class,
            Category::class,
            BrandSetting::class,
            Tag::class,
            Banner::class,
            HomeSection::class,
            HomeSectionBanner::class,
            HomeDepartment::class,
            BrowseSection::class,
            AppSetting::class,
            DeliveryZone::class,
            OfferPage::class,
            Policy::class,
            Faq::class,
            ProductQtyLimit::class,
        ];

        $bump = static fn () => StorefrontCache::bump();
        foreach ($storefrontModels as $modelClass) {
            $modelClass::saved($bump);
            $modelClass::deleted($bump);
        }
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('api-general', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('otp-send', function (Request $request) {
            $phone = Customer::normalizePhone((string) $request->input('phone', ''));
            $ip    = (string) $request->ip();

            return [
                Limit::perMinute(5)->by("otp-ip:{$ip}"),
                Limit::perDay(25)->by("otp-ip-day:{$ip}"),
                Limit::perMinute(2)->by("otp-phone:{$phone}"),
                Limit::perDay(6)->by("otp-phone-day:{$phone}"),
            ];
        });

        RateLimiter::for('otp-verify', function (Request $request) {
            $phone = Customer::normalizePhone((string) $request->input('phone', ''));
            return [
                Limit::perMinute(10)->by("otp-verify-ip:{$request->ip()}"),
                Limit::perMinute(6)->by("otp-verify-phone:{$phone}"),
            ];
        });

        RateLimiter::for('auth-login', function (Request $request) {
            $phone = Customer::normalizePhone((string) $request->input('phone', ''));
            return [
                Limit::perMinute(10)->by("login-ip:{$request->ip()}"),
                Limit::perMinute(5)->by("login-phone:{$phone}|{$request->ip()}"),
            ];
        });

        RateLimiter::for('welcome-coupon', function (Request $request) {
            return Limit::perMinute(3)->by("welcome-coupon:{$request->ip()}");
        });

        RateLimiter::for('public-lookup', function (Request $request) {
            return Limit::perMinute(20)->by("lookup:{$request->ip()}");
        });
    }
}
