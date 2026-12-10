<?php

declare(strict_types=1);

namespace Modules\Kktc\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;

class KktcProductionSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('migrate', [
            '--path' => 'database/settings',
            '--force' => true,
        ]);

        Role::findOrCreate('admin', 'web');

        $this->call([
            KktcLocationSeeder::class,
            KktcCategorySeeder::class,
            KktcPageSeeder::class,
        ]);
    }
}
