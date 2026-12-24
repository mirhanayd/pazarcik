<?php

declare(strict_types=1);

namespace Modules\Kktc\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Kktc\Console\CreateAdminCommand;
use Modules\Kktc\Http\Middleware\SetApiLocale;
use Modules\Kktc\Jobs\ModerateListing;
use Modules\Kktc\Models\DeviceToken;
use Modules\Kktc\Models\Neighborhood;
use Modules\Kktc\Support\KktcLocations;
use Modules\Listing\Models\Listing;
use Modules\Location\Models\City;
use Modules\Location\Models\District;
use Modules\User\App\Models\User;

class KktcServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(module_path('Kktc', 'config/kktc.php'), 'kktc');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('Kktc', 'Database/migrations'));
        $this->loadTranslationsFrom(module_path('Kktc', 'lang'), 'kktc');

        if ($this->app->runningInConsole()) {
            $this->commands([CreateAdminCommand::class]);
        }

        $this->registerListingRelations();
        $this->registerRateLimiters();
        $this->registerCacheInvalidation();
        $this->registerLocationSync();
        $this->registerModerationHook();
        $this->registerAccountCleanup();

        Route::middleware(['api', SetApiLocale::class, 'throttle:kktc-api'])
            ->prefix('api/v1')
            ->name('api.v1.')
            ->group(module_path('Kktc', 'routes/api.php'));
    }

    private function registerListingRelations(): void
    {
        Listing::resolveRelationUsing(
            'kktcDistrict',
            static fn (Listing $listing): BelongsTo => $listing->belongsTo(District::class, 'district_id'),
        );

        Listing::resolveRelationUsing(
            'kktcNeighborhood',
            static fn (Listing $listing): BelongsTo => $listing->belongsTo(Neighborhood::class, 'neighborhood_id'),
        );
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('kktc-api', static fn (Request $request): Limit => Limit::perMinute(120)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('kktc-auth', static fn (Request $request): Limit => Limit::perMinute(10)
            ->by((string) $request->ip()));

        RateLimiter::for('kktc-ai', static fn (Request $request): Limit => Limit::perDay(
            max(1, (int) config('kktc.ai.daily_limit_per_user', 30))
        )->by('ai:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('kktc-write', static fn (Request $request): Limit => Limit::perMinute(20)
            ->by('write:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }

    private function registerCacheInvalidation(): void
    {
        $forget = static fn (Model $model): mixed => KktcLocations::forget();

        foreach ([City::class, District::class, Neighborhood::class] as $model) {
            $model::saved($forget);
            $model::deleted($forget);
        }
    }

    private function registerLocationSync(): void
    {
        Listing::saving(static function (Listing $listing): void {
            if (! $listing->isDirty(['district_id', 'neighborhood_id']) || $listing->getAttribute('district_id') === null) {
                return;
            }

            $districtId = (int) $listing->getAttribute('district_id');
            $neighborhoodId = $listing->getAttribute('neighborhood_id');
            $location = KktcLocations::resolve($districtId, $neighborhoodId !== null ? (int) $neighborhoodId : null)
                ?? KktcLocations::resolve($districtId);

            if ($location !== null) {
                $listing->forceFill($location);
            }
        });
    }

    private function registerAccountCleanup(): void
    {
        User::deleted(static fn (User $user): mixed => DeviceToken::forgetUser((int) $user->getKey()));
    }

    private function registerModerationHook(): void
    {
        Listing::created(static function (Listing $listing): void {
            if (! config('kktc.ai.moderation_enabled')) {
                return;
            }

            ModerateListing::dispatch((int) $listing->getKey())->afterCommit();
        });
    }
}
