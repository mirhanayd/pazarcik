<?php

declare(strict_types=1);

namespace Modules\Store;

use Filament\Contracts\Plugin;
use Filament\Panel;

final class StorePlugin implements Plugin
{
    public function getId(): string
    {
        return 'store';
    }

    public static function make(): static
    {
        return app(self::class);
    }

    public function register(Panel $panel): void
    {
        $panel->discoverResources(
            in: module_path('Store', 'Filament/Admin/Resources'),
            for: 'Modules\\Store\\Filament\\Admin\\Resources',
        );
    }

    public function boot(Panel $panel): void {}
}
