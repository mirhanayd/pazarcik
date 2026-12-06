<?php

declare(strict_types=1);

namespace Modules\Kktc\Database\Seeders;

use Illuminate\Database\Seeder;

class KktcDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            KktcLocationSeeder::class,
            KktcCategorySeeder::class,
            KktcDemoListingSeeder::class,
        ]);
    }
}
