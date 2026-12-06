<?php

declare(strict_types=1);

namespace Modules\Kktc\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Category\Models\Category;
use Modules\Listing\Models\Listing;
use Modules\Location\Models\District;

/**
 * OpenClassify'ın demo ilanlarını KKTC'ye taşır: her ilana bir köy, TL fiyat ve
 * aktif bir Pazarcık kategorisi verir. Yalnızca slug'ı "demo-" ile başlayan ilanlara dokunur.
 */
class KktcDemoListingSeeder extends Seeder
{
    public function run(): void
    {
        $districts = District::query()
            ->with('city:id,name')
            ->whereHas('city.country', fn ($query) => $query->where('code', config('kktc.country.code')))
            ->get(['id', 'name', 'city_id']);
        $leafCategories = Category::query()->active()->whereNotNull('parent_id')->pluck('id');

        if ($districts->isEmpty() || $leafCategories->isEmpty()) {
            return;
        }

        // Lansman Lefke'de olduğu için demo ilanların yarısı Lefke'ye düşsün.
        $lefke = $districts->filter(fn (District $district): bool => $district->city?->name === 'Lefke')->values();

        Listing::query()->where('slug', 'like', 'demo-%')->orderBy('id')->each(
            function (Listing $listing, int $index) use ($districts, $lefke, $leafCategories): void {
                $pool = $index % 2 === 0 && $lefke->isNotEmpty() ? $lefke : $districts;
                /** @var District $district */
                $district = $pool->get($index % $pool->count());

                $listing->forceFill([
                    'country' => config('kktc.country.name'),
                    'city' => $district->city?->name,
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
