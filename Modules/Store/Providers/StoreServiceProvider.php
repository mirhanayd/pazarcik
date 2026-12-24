<?php

declare(strict_types=1);

namespace Modules\Store\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Kktc\Http\Middleware\SetApiLocale;
use Modules\Store\Events\StoreOrderChanged;
use Modules\Store\Events\StoreStatusChanged;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Support\StoreNotifier;
use Modules\User\App\Models\User;

class StoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(module_path('Store', 'config/store.php'), 'store');

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->call(static fn () => StoreOrder::expireUnanswered())->name('store:expire-orders')->everyMinute()->withoutOverlapping();
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('Store', 'Database/migrations'));
        $this->loadRoutesFrom(module_path('Store', 'routes/web.php'));
        $this->loadViewsFrom(module_path('Store', 'resources/views'), 'store');
        $this->loadTranslationsFrom(module_path('Store', 'lang'), 'store');

        Event::listen(StoreOrderChanged::class, StoreNotifier::orderChanged(...));
        Event::listen(StoreStatusChanged::class, StoreNotifier::storeStatusChanged(...));

        Broadcast::channel('users.{id}.orders', static fn (User $user, int|string $id): bool => (int) $user->getKey() === (int) $id);

        RateLimiter::for('store-orders', static fn (Request $request): Limit => Limit::perMinute(10)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        User::deleted(static function (Model $user): void {
            Store::closeForUser((int) $user->getKey());
            StoreOrder::releaseCustomer((int) $user->getKey());
        });

        Route::middleware(['api', SetApiLocale::class, 'throttle:kktc-api'])
            ->prefix('api/v1')
            ->name('api.v1.')
            ->group(module_path('Store', 'routes/api.php'));
    }
}
