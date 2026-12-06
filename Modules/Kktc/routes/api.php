<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Kktc\Http\Controllers\Api\V1\AiController;
use Modules\Kktc\Http\Controllers\Api\V1\AuthController;
use Modules\Kktc\Http\Controllers\Api\V1\ConversationController;
use Modules\Kktc\Http\Controllers\Api\V1\DeviceTokenController;
use Modules\Kktc\Http\Controllers\Api\V1\FavoriteController;
use Modules\Kktc\Http\Controllers\Api\V1\ListingController;
use Modules\Kktc\Http\Controllers\Api\V1\MetaController;
use Modules\Kktc\Http\Controllers\Api\V1\OfferController;
use Modules\Kktc\Http\Controllers\Api\V1\RealtimeController;
use Modules\Kktc\Http\Controllers\Api\V1\ReportController;

Route::get('meta', [MetaController::class, 'index'])->name('meta');

Route::middleware('throttle:kktc-auth')->group(function (): void {
    Route::post('auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');
});

Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
Route::get('listings/{listing}', [ListingController::class, 'show'])->whereNumber('listing')->name('listings.show');
Route::get('users/{user}/listings', [ListingController::class, 'bySeller'])->whereNumber('user')->name('users.listings');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('me', [AuthController::class, 'me'])->name('me');
    Route::patch('me', [AuthController::class, 'update'])->name('me.update');
    Route::delete('me', [AuthController::class, 'destroy'])->name('me.destroy');
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    Route::get('me/listings', [ListingController::class, 'mine'])->name('me.listings');

    Route::middleware('throttle:kktc-write')->group(function (): void {
        Route::post('listings', [ListingController::class, 'store'])->name('listings.store');
        Route::post('listings/{listing}', [ListingController::class, 'update'])->whereNumber('listing')->name('listings.update');
        Route::delete('listings/{listing}', [ListingController::class, 'destroy'])->whereNumber('listing')->name('listings.destroy');
        Route::post('listings/{listing}/sold', [ListingController::class, 'markSold'])->whereNumber('listing')->name('listings.sold');
        Route::post('listings/{listing}/republish', [ListingController::class, 'republish'])->whereNumber('listing')->name('listings.republish');

        Route::post('listings/{listing}/offers', [OfferController::class, 'store'])->whereNumber('listing')->name('offers.store');
        Route::post('listings/{listing}/conversation', [ConversationController::class, 'start'])->whereNumber('listing')->name('conversations.start');
        Route::post('conversations/{conversation}/messages', [ConversationController::class, 'send'])->whereNumber('conversation')->name('conversations.send');
        Route::post('reports', [ReportController::class, 'store'])->name('reports.store');
    });

    Route::get('favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('listings/{listing}/favorite', [FavoriteController::class, 'toggle'])->whereNumber('listing')->name('favorites.toggle');

    Route::get('offers', [OfferController::class, 'index'])->name('offers.index');
    Route::post('offers/{offer}/{action}', [OfferController::class, 'respond'])
        ->whereNumber('offer')->whereIn('action', ['accept', 'decline', 'withdraw'])->name('offers.respond');

    Route::get('conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('conversations/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation')->name('conversations.show');

    Route::post('broadcasting/auth', [RealtimeController::class, 'auth'])->name('broadcasting.auth');

    Route::post('devices', [DeviceTokenController::class, 'store'])->name('devices.store');
    Route::delete('devices', [DeviceTokenController::class, 'destroy'])->name('devices.destroy');

    Route::middleware('throttle:kktc-ai')->group(function (): void {
        Route::post('ai/listing-draft', [AiController::class, 'listingDraft'])->name('ai.listing-draft');
        Route::post('ai/price-suggestion', [AiController::class, 'priceSuggestion'])->name('ai.price-suggestion');
    });
});
