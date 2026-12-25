<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('general.sender_email', fn (?string $current): string => $current === 'hello@example.com' ? '' : (string) $current);
    }
};
