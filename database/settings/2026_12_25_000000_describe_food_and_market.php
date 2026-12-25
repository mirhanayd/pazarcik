<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('general.site_description', fn (?string $current): ?string => $current === 'KKTC\'nin ikinci el al-sat pazarı.'
            ? 'KKTC\'de al-sat, yemek siparişi ve market.'
            : $current);
    }
};
