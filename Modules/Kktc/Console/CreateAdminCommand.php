<?php

declare(strict_types=1);

namespace Modules\Kktc\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Modules\User\App\Models\User;

final class CreateAdminCommand extends Command
{
    protected $signature = 'kktc:admin {email} {--name=Pazarcık} {--password=}';

    protected $description = 'Create an admin account or reset its password';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Invalid email address.');

            return self::FAILURE;
        }

        $password = trim((string) $this->option('password'));
        $generated = $password === '';

        if ($generated) {
            $password = Str::password(16, symbols: false);
        }

        if (mb_strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        User::ensureAdmin($email, (string) $this->option('name'), $password);

        $this->info('Admin ready: '.$email);

        if ($generated) {
            $this->line('Password: '.$password);
        }

        return self::SUCCESS;
    }
}
