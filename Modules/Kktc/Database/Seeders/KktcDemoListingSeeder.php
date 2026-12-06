<?php

declare(strict_types=1);

namespace Modules\Kktc\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Category\Models\Category;
use Modules\Kktc\Support\KktcLocations;
use Modules\Listing\Models\Listing;
use Modules\Location\Models\City;
use Modules\Location\Models\District;

class KktcDemoListingSeeder extends Seeder
{
    public function run(): void
    {
        $country = KktcLocations::country();

        if (! $country) {
            return;
        }

        $cityNames = City::query()->where('country_id', $country->getKey())->pluck('name', 'id');
        $districts = District::query()->whereIn('city_id', $cityNames->keys())->get(['id', 'name', 'city_id']);
        $leafCategories = Category::query()->active()->whereNotNull('parent_id')->pluck('id');

        if ($districts->isEmpty() || $leafCategories->isEmpty()) {
            return;
        }

        $lefke = $districts->filter(fn (District $district): bool => $cityNames->get($district->city_id) === 'Lefke')->values();

        Listing::query()->where('slug', 'like', 'demo-%')->orderBy('id')->each(
            function (Listing $listing, int $index) use ($districts, $lefke, $leafCategories, $cityNames): void {
                $pool = $index % 2 === 0 && $lefke->isNotEmpty() ? $lefke : $districts;

                $district = $pool->get($index % $pool->count());

                $listing->forceFill([
                    'country' => config('kktc.country.name'),
                    'city' => $cityNames->get($district->city_id),
                    'district_id' => $district->getKey(),
                    'district' => $district->name,
                    'neighborhood_id' => null,
                    'neighborhood' => null,
                    'currency' => 'TRY',
                    'category_id' => $leafCategories->get($index % $leafCategories->count()),
                    'item_condition' => ['new', 'like_new', 'good', 'fair'][$index % 4],
                ])->saveQuietly();
            }
        );
    }
}
