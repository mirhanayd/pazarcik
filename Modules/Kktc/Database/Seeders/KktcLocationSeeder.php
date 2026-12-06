<?php

declare(strict_types=1);

namespace Modules\Kktc\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Kktc\Models\Neighborhood;
use Modules\Kktc\Support\KktcLocations;
use Modules\Location\Models\City;
use Modules\Location\Models\Country;
use Modules\Location\Models\District;

/**
 * KKTC'yi tek aktif ülke yapar; 6 ilçeyi, köyleri ve mahalleleri ekler.
 * Var olan kayıtları silmez, böylece admin panelinden eklenenler korunur.
 */
class KktcLocationSeeder extends Seeder
{
    public function run(): void
    {
        $country = Country::query()->updateOrCreate(
            ['code' => config('kktc.country.code')],
            [
                'name' => config('kktc.country.name'),
                'phone_code' => config('kktc.country.phone_code'),
                'is_active' => true,
            ],
        );

        Country::query()->whereKeyNot($country->getKey())->update(['is_active' => false]);

        /** @var array<string, array{villages: list<string>, neighborhoods: array<string, list<string>>}> $data */
        $data = require module_path('Kktc', 'Data/locations.php');

        foreach ($data as $cityName => $cityData) {
            $city = City::query()->updateOrCreate(
                ['country_id' => $country->getKey(), 'name' => $cityName],
                ['is_active' => true],
            );

            foreach ($cityData['villages'] as $villageName) {
                $district = District::query()->updateOrCreate(
                    ['city_id' => $city->getKey(), 'name' => $villageName],
                    ['is_active' => true],
                );

                foreach ($cityData['neighborhoods'][$villageName] ?? [] as $neighborhoodName) {
                    Neighborhood::query()->updateOrCreate(
                        ['district_id' => $district->getKey(), 'name' => $neighborhoodName],
                        ['is_active' => true],
                    );
                }
            }
        }

        KktcLocations::forget();
    }
}
