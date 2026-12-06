<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('general.site_name', fn (): string => 'Pazarcık');
        $this->migrator->update('general.site_description', fn (): string => 'KKTC\'nin ikinci el al-sat pazarı.');
        $this->migrator->update('general.sender_name', fn (): string => 'Pazarcık');
        $this->migrator->update('general.default_language', fn (): string => 'tr');
        $this->migrator->update('general.default_country_code', fn (): string => '+90');
        $this->migrator->update('general.currencies', fn (): array => ['TRY', 'GBP', 'EUR', 'USD']);
    }
};
