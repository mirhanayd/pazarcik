<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Modules\Favorite\App\Models\FavoriteListing;
use Modules\Listing\Models\Listing;

final class ListingCollection
{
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
