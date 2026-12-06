<?php

use App\Http\Controllers\PrintAbandonedCartController;
use App\Http\Controllers\PrintOrderController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/orders/{id}/print', PrintOrderController::class)
        ->whereNumber('id')
        ->name('orders.print');

    Route::get('/abandoned-carts/{id}/print', PrintAbandonedCartController::class)
        ->whereNumber('id')
        ->name('abandoned-cart.print');
});

Route::get('/storage/{path}', function (string $path) {
    $disk = Storage::disk('public');
    abort_unless(!str_contains($path, '..') && $disk->exists($path), 404);

    return $disk->response($path, null, [
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->where('path', '.*');
