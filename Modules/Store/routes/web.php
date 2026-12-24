<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Store\Http\Controllers\CartController;
use Modules\Store\Http\Controllers\CheckoutController;
use Modules\Store\Http\Controllers\Merchant\OrderController as MerchantOrderController;
use Modules\Store\Http\Controllers\Merchant\ProductController;
use Modules\Store\Http\Controllers\Merchant\SectionController;
use Modules\Store\Http\Controllers\Merchant\StoreController as MerchantStoreController;
use Modules\Store\Http\Controllers\OrderController;
use Modules\Store\Http\Controllers\StoreController;
use Modules\Store\Http\Middleware\EnsureStoreOwner;
use Modules\Store\Http\Requests\OrderActionRequest;

Route::middleware('web')->group(function (): void {
    Route::get('/food', [StoreController::class, 'restaurants'])->name('stores.restaurants');
    Route::get('/market', [StoreController::class, 'markets'])->name('stores.markets');
    Route::get('/stores/{store:slug}', [StoreController::class, 'show'])->name('stores.show');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/stores/{store:slug}/cart', [CartController::class, 'store'])->name('stores.cart.store');
    Route::patch('/stores/{store:slug}/cart/{line}', [CartController::class, 'update'])->name('stores.cart.update');

    Route::middleware('auth')->group(function (): void {
        Route::get('/stores/{store:slug}/checkout', [CheckoutController::class, 'create'])->name('stores.checkout');
        Route::post('/stores/{store:slug}/checkout', [CheckoutController::class, 'store'])
            ->middleware('throttle:store-orders')
            ->name('stores.checkout.store');

        Route::prefix('panel')->name('panel.')->group(function (): void {
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
            Route::post('/orders/{order}/review', [OrderController::class, 'review'])->name('orders.review');
            Route::post('/orders/{order}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');

            Route::get('/stores', [MerchantStoreController::class, 'index'])->name('stores.index');
            Route::get('/stores/create', [MerchantStoreController::class, 'create'])->name('stores.create');
            Route::post('/stores', [MerchantStoreController::class, 'store'])->name('stores.store');

            Route::middleware(EnsureStoreOwner::class)
                ->prefix('stores/{store}')
                ->whereNumber(['store', 'product', 'section'])
                ->name('stores.')
                ->scopeBindings()
                ->group(function (): void {
                    Route::get('/edit', [MerchantStoreController::class, 'edit'])->name('edit');
                    Route::put('/', [MerchantStoreController::class, 'update'])->name('update');
                    Route::delete('/', [MerchantStoreController::class, 'destroy'])->name('destroy');
                    Route::post('/accepting', [MerchantStoreController::class, 'accepting'])->name('accepting');

                    Route::get('/orders', [MerchantOrderController::class, 'index'])->name('orders.index');
                    Route::get('/orders/history', [MerchantOrderController::class, 'history'])->name('orders.history');
                    Route::post('/orders/{order}/{action}', [MerchantOrderController::class, 'update'])
                        ->whereIn('action', OrderActionRequest::ACTIONS)
                        ->name('orders.update');

                    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
                    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
                    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
                    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
                    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
                    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
                    Route::post('/products/{product}/availability', [ProductController::class, 'availability'])->name('products.availability');

                    Route::post('/sections', [SectionController::class, 'store'])->name('sections.store');
                    Route::put('/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
                    Route::post('/sections/{section}/up', [SectionController::class, 'up'])->name('sections.up');
                    Route::delete('/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
                });
        });
    });
});
