<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Store\Http\Controllers\Api\V1\BusinessController;
use Modules\Store\Http\Controllers\Api\V1\OrderController;
use Modules\Store\Http\Controllers\Api\V1\StoreController;
use Modules\Store\Http\Middleware\EnsureStoreOwner;
use Modules\Store\Http\Requests\OrderActionRequest;

Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
Route::get('stores/{store}', [StoreController::class, 'show'])->whereNumber('store')->name('stores.show');
Route::post('stores/{store}/quote', [StoreController::class, 'quote'])->whereNumber('store')->name('stores.quote');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('stores/{store}/orders', [OrderController::class, 'store'])
        ->whereNumber('store')
        ->middleware('throttle:store-orders')
        ->name('stores.orders.store');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/defaults', [OrderController::class, 'defaults'])->name('orders.defaults');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order}/review', [OrderController::class, 'review'])->name('orders.review');

    Route::get('me/stores', [BusinessController::class, 'index'])->name('me.stores.index');
    Route::post('me/stores', [BusinessController::class, 'store'])->middleware('throttle:10,1')->name('me.stores.store');

    Route::middleware(EnsureStoreOwner::class)
        ->prefix('me/stores/{store}')
        ->whereNumber(['store', 'product'])
        ->name('me.stores.')
        ->scopeBindings()
        ->group(function (): void {
            Route::get('/', [BusinessController::class, 'overview'])->name('overview');
            Route::post('submit', [BusinessController::class, 'submit'])->name('submit');
            Route::post('accepting', [BusinessController::class, 'accepting'])->name('accepting');
            Route::get('orders', [BusinessController::class, 'orders'])->name('orders.index');
            Route::post('orders/{order}/{action}', [BusinessController::class, 'updateOrder'])
                ->whereIn('action', OrderActionRequest::ACTIONS)
                ->name('orders.update');
            Route::get('products', [BusinessController::class, 'products'])->name('products.index');
            Route::post('products/{product}/availability', [BusinessController::class, 'availability'])->name('products.availability');
            Route::post('products/{product}/stock', [BusinessController::class, 'stock'])->name('products.stock');
        });
});
