<?php

declare(strict_types=1);

namespace Modules\Store\Support;

use Illuminate\Http\Request;
use Modules\Kktc\Support\KktcLocations;
use Modules\Store\Models\StoreOrder;

final class DeliveryPlace
{
    private const KEY = 'store_delivery_district';

    public static function remember(Request $request): ?int
    {
        if ($request->has('district')) {
            $request->session()->put(self::KEY, self::nameOf($request->integer('district')) !== null ? $request->integer('district') : 0);
        }

        return self::current($request);
    }

    public static function current(Request $request): ?int
    {
        $userId = $request->user()?->getAuthIdentifier();
        $districtId = $request->session()->get(self::KEY)
            ?? ($userId !== null ? StoreOrder::lastPlacedBy((int) $userId)?->getAttribute('district_id') : null);

        return (int) $districtId > 0 ? (int) $districtId : null;
    }

    public static function nameOf(int $districtId): ?string
    {
        foreach (KktcLocations::adminDistrictOptions() as $districts) {
            if (isset($districts[$districtId])) {
                return $districts[$districtId];
            }
        }

        return null;
    }

    public static function knownIds(): array
    {
        return array_merge(...array_values(array_map(array_keys(...), KktcLocations::adminDistrictOptions())));
    }
}
