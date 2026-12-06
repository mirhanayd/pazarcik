<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

use Illuminate\Support\Facades\Cache;
use Modules\Kktc\Models\Neighborhood;
use Modules\Location\Models\City;
use Modules\Location\Models\Country;
use Modules\Location\Models\District;

/**
 * KKTC konum ağacına erişim. Eşleşme: Country=KKTC, City=ilçe, District=köy/belde,
 * Neighborhood=mahalle.
 */
class KktcLocations
{
    public const CACHE_KEY = 'kktc.locations.tree';

    public static function country(): ?Country
    {
        return Country::query()->where('code', config('kktc.country.code'))->first();
    }

    /**
     * @return list<array{id:int,name:string,districts:list<array{id:int,name:string,neighborhoods:list<array{id:int,name:string}>}>}>
     */
    public static function tree(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, static function (): array {
            $country = self::country();

            if (! $country) {
                return [];
            }

            $cities = City::query()->active()->where('country_id', $country->getKey())->orderBy('name')->get(['id', 'name']);
            $districts = District::query()->whereIn('city_id', $cities->pluck('id'))->where('is_active', true)
                ->orderBy('name')->get(['id', 'name', 'city_id'])->groupBy('city_id');
            $neighborhoods = Neighborhood::query()->active()
                ->whereIn('district_id', $districts->flatten()->pluck('id'))
                ->orderBy('name')->get(['id', 'name', 'district_id'])->groupBy('district_id');

            return $cities->map(static fn (City $city): array => [
                'id' => (int) $city->id,
                'name' => (string) $city->name,
                'districts' => collect($districts->get($city->id, []))->map(static fn (District $district): array => [
                    'id' => (int) $district->id,
                    'name' => (string) $district->name,
                    'neighborhoods' => collect($neighborhoods->get($district->id, []))->map(static fn (Neighborhood $n): array => [
                        'id' => (int) $n->id,
                        'name' => (string) $n->name,
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all();
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * İlçe/köy/mahalle kimliklerini doğrulayıp ilana yazılacak alanlara çevirir.
     * Köy ilçeye, mahalle köye ait değilse null döner.
     *
     * @return array{country:string,city:string,district_id:int,district:string,neighborhood_id:?int,neighborhood:?string}|null
     */
    public static function resolve(int $districtId, ?int $neighborhoodId = null): ?array
    {
        $district = District::query()->with('city.country')->whereKey($districtId)->first();
        $city = $district?->city;

        if (! $district || ! $city || (string) $city->country?->code !== (string) config('kktc.country.code')) {
            return null;
        }

        $neighborhood = null;

        if ($neighborhoodId !== null) {
            $neighborhood = Neighborhood::query()->whereKey($neighborhoodId)->where('district_id', $district->getKey())->first();

            if (! $neighborhood) {
                return null;
            }
        }

        return [
            'country' => (string) config('kktc.country.name'),
            'city' => (string) $city->name,
            'district_id' => (int) $district->getKey(),
            'district' => (string) $district->name,
            'neighborhood_id' => $neighborhood ? (int) $neighborhood->getKey() : null,
            'neighborhood' => $neighborhood ? (string) $neighborhood->name : null,
        ];
    }
}
