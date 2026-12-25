<?php

declare(strict_types=1);

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Modules\Site\App\Http\Controllers\HomeController;
use Modules\Site\App\Http\Controllers\LanguageController;
use Modules\Site\App\Http\Controllers\PublicMediaController;
use Modules\Store\Models\Store;

Route::get('/storage/{path}', [PublicMediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media.legacy');

Route::middleware('web')->group(function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->name('lang.switch');
    Route::get('/dashboard', static fn (): RedirectResponse => redirect()->route(match (true) {
        ! auth()->check() => 'login',
        Store::isOwner((int) auth()->id()) => 'business.index',
        default => 'panel.listings.index',
    }))->name('dashboard');
});
