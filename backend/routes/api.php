<?php

use App\Http\Controllers\Api\AbandonedCartController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\AppConfigController;
use App\Http\Controllers\Api\AppInstallController;
use App\Http\Controllers\Api\BrowseSectionController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\HomeDepartmentController;
use App\Http\Controllers\Api\HomeSectionController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\WalletTopupController;
use App\Http\Controllers\Api\WooWebhookController;
use App\Http\Middleware\VerifyV2ApiKey;
use Illuminate\Support\Facades\Route;

// ── Native Catalog & Coupons v2 (Authenticated via ApiKey Basic Auth) ────────
Route::prefix('v2')->middleware([VerifyV2ApiKey::class, 'throttle:api-general'])->group(function () {
    Route::get('/storefront-init', [CatalogController::class, 'storefrontInit']);
    Route::get('/products', [CatalogController::class, 'products']);
    Route::get('/products/{id}', [CatalogController::class, 'product'])->whereNumber('id');
    Route::get('/categories', [CatalogController::class, 'categories']);
    Route::get('/category-sections', [CatalogController::class, 'categorySections']);
    Route::get('/brands', [CatalogController::class, 'brands']);
    Route::get('/coupons/validate', [CatalogController::class, 'validateCoupon']);
});

// ── Products & Categories (Native local catalog — mobile app compatibility) ──
Route::middleware('throttle:api-general')->group(function () {
    Route::get('/products', [CatalogController::class, 'products']);
    Route::get('/products/{id}', [CatalogController::class, 'product'])->whereNumber('id');
    Route::get('/categories', [CatalogController::class, 'categories']);
    Route::get('/category-sections', [CatalogController::class, 'categorySections']);
    Route::get('/brands', [CatalogController::class, 'brands']);

    // ── App Config & Storefront Sections ─────────────────────────────────────
    Route::get('/storefront-version', fn () => response()->json([
        'version' => \App\Support\StorefrontCache::version(),
    ])->header('Cache-Control', 'no-store, no-cache, must-revalidate'));

    Route::get('/app-config', [AppConfigController::class, 'index']);
    Route::get('/home-sections', [HomeSectionController::class, 'index']);
    Route::get('/browse-sections', [BrowseSectionController::class, 'index']);
    Route::get('/home-departments', [HomeDepartmentController::class, 'index']);
    Route::get('/delivery-eligibility', [OrderController::class, 'deliveryEligibility']);

    // ── Customers ────────────────────────────────────────────────────────────
    Route::get('/customers/find', [CustomerController::class, 'findByPhone'])
        ->middleware('throttle:public-lookup');
    Route::post('/customers', [CustomerController::class, 'createCustomer'])
        ->middleware('throttle:auth-login');
    Route::put('/customers/{id}', [CustomerController::class, 'updateCustomer'])->whereNumber('id');
    Route::get('/customers/{id}', [CustomerController::class, 'getCustomer'])->whereNumber('id');

    // ── Wallet ───────────────────────────────────────────────────────────────
    Route::get('/wallet/{id}', [CustomerController::class, 'walletBalance'])->whereNumber('id');
    Route::get('/wallet/{id}/transactions', [CustomerController::class, 'walletTransactions'])->whereNumber('id');
    Route::post('/wallet/{id}/credit', [CustomerController::class, 'walletCredit'])->whereNumber('id');
    Route::post('/wallet/{id}/debit', [CustomerController::class, 'walletDebit'])->whereNumber('id');
    Route::post('/wallet-topups/create', [WalletTopupController::class, 'create']);
    Route::get('/wallet-topups/{id}/status', [WalletTopupController::class, 'status'])->whereNumber('id');

    // ── Orders & Coupons (Legacy app routes — powered natively) ──────────────
    Route::post('/orders', [CustomerController::class, 'createOrder']);
    Route::get('/orders', [CustomerController::class, 'getOrders']);
    Route::get('/coupons', [CustomerController::class, 'validateCoupon']);

    // ── Welcome Offer ────────────────────────────────────────────────────────
    Route::get('/welcome-offer', [CustomerController::class, 'welcomeOffer']);
    Route::post('/welcome-offer/generate-coupon', [CustomerController::class, 'generateWelcomeCoupon'])
        ->middleware('throttle:welcome-coupon');

    // ── Orders (Unified Native Checkout: PayMob + COD + Order History) ───────
    Route::prefix('paymob-orders')->group(function () {
        Route::get('/', [OrderController::class, 'customerOrders']);
        Route::post('/create', [OrderController::class, 'create']);
        Route::get('/{id}/status', [OrderController::class, 'status'])->whereNumber('id');
        Route::get('/{id}', [OrderController::class, 'show'])->whereNumber('id');
    });

    // ── Order Tracking ───────────────────────────────────────────────────────
    Route::post('/orders/track', [OrderController::class, 'track']);
    Route::post('/orders/public-track', [OrderController::class, 'publicTrack'])
        ->middleware('throttle:public-lookup');
    Route::patch('/orders/track/{wooOrderId}/paid', [OrderController::class, 'markPaid']);

    // ── Customer Addresses ───────────────────────────────────────────────────
    Route::get('/addresses', [AddressController::class, 'index']);
    Route::post('/addresses', [AddressController::class, 'store']);
    Route::put('/addresses/{id}', [AddressController::class, 'update'])->whereNumber('id');
    Route::delete('/addresses/{id}', [AddressController::class, 'destroy'])->whereNumber('id');

    // ── FCM Device Tokens & Analytics ────────────────────────────────────────
    Route::post('/fcm-token', [CustomerController::class, 'saveFcmToken']);
    Route::post('/app-installs', [AppInstallController::class, 'track']);

    // ── Abandoned Carts (Customer endpoints) ─────────────────────────────────
    Route::post('/abandoned-cart', [AbandonedCartController::class, 'store']);
    Route::delete('/abandoned-cart/{phone}', [AbandonedCartController::class, 'destroy']);
});

// ── Auth & Phone OTP (Strict Rate Limiting) ──────────────────────────────────
Route::post('/auth/login', [CustomerController::class, 'login'])->middleware('throttle:auth-login');
Route::post('/auth/logout', [CustomerController::class, 'logout'])->middleware('throttle:api-general');
Route::post('/otp/send', [OtpController::class, 'send'])->middleware('throttle:otp-send');
Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:otp-verify');

// ── Abandoned Carts (Admin/Server-to-Server only) ────────────────────────────
Route::middleware([VerifyV2ApiKey::class, 'throttle:api-general'])->group(function () {
    Route::post('/abandoned-cart/{cart}/convert', [AbandonedCartController::class, 'convertToOrder']);
    Route::patch('/abandoned-cart/{cart}/status', [AbandonedCartController::class, 'updateStatus']);
});

// ── Webhooks (Signature-verified, never rate-blocked for payment gateway) ────
Route::post('/webhooks/paymob', [PaymentController::class, 'webhook']);
Route::post('/webhooks/woocommerce', [WooWebhookController::class, 'handle']);
