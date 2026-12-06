<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Modules\Favorite\App\Models\FavoriteListing;
use Modules\Listing\Models\Listing;

/**
 * Sayfalı ilan listesi: { data: [...], meta: { page, per_page, total, last_page } }.
 */
final class ListingCollection
{
    /** @return array{data: list<array>, meta: array{page:int, per_page:int, total:int, last_page:int}} */
    public static function make(LengthAwarePaginator $paginator, Request $request): array
    {
        $favoriteIds = $request->user()
            ? FavoriteListing::idsForUser((int) $request->user()->getKey())
            : [];

        return [
            'data' => collect($paginator->items())
                ->map(static fn (Listing $listing): array => (new ListingResource($listing))
                    ->withFavoriteIds($favoriteIds)
                    ->resolve($request))
                ->values()
                ->all(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }
}
