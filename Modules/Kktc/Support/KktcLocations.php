<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

use Illuminate\Support\Facades\Cache;
use Modules\Kktc\Models\Neighborhood;
use Modules\Location\Models\City;
use Modules\Location\Models\Country;
use Modules\Location\Models\District;

class KktcLocations
{
    public const CACHE_KEY = 'kktc.locations.tree';

    public static function country(): ?Country
    {
        return Country::query()->where('code', config('kktc.country.code'))->first();
    }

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

    public static function cities(): array
    {
        return array_map(static fn (array $city): array => ['id' => $city['id'], 'name' => $city['name']], self::tree());
    }

    public static function districtsForCity(int $cityId): array
    {
        $city = collect(self::tree())->firstWhere('id', $cityId);

        return is_array($city)
            ? array_map(static fn (array $district): array => ['id' => $district['id'], 'name' => $district['name']], $city['districts'])
            : [];
    }

    public static function adminDistrictOptions(): array
    {
        return collect(self::tree())
            ->mapWithKeys(static fn (array $city): array => [
                $city['name'] => collect($city['districts'])->mapWithKeys(static fn (array $district): array => [$district['id'] => $district['name']])->all(),
            ])
            ->all();
    }

    public static function neighborhoodOptions(mixed $districtId): array
    {
        if (! is_numeric($districtId)) {
            return [];
        }

        foreach (self::tree() as $city) {
            foreach ($city['districts'] as $district) {
                if ($district['id'] === (int) $districtId) {
                    return collect($district['neighborhoods'])->pluck('name', 'id')->all();
                }
            }
        }

        return [];
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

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
