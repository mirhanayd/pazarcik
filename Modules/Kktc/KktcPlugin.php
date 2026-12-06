<?php

declare(strict_types=1);

namespace Modules\Kktc;

use Filament\Contracts\Plugin;
use Filament\Panel;

final class KktcPlugin implements Plugin
{
    public function getId(): string
    {
        return 'kktc';
    }

    public static function make(): static
    {
        return app(self::class);
    }

    public function register(Panel $panel): void
    {
        $panel->discoverResources(
            in: module_path('Kktc', 'Filament/Admin/Resources'),
            for: 'Modules\\Kktc\\Filament\\Admin\\Resources',
        );
    }

    public function boot(Panel $panel): void {}
}
