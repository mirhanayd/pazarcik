<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Favorite\App\Models\FavoriteListing;
use Modules\Kktc\Http\Resources\ListingCollection;
use Modules\Listing\Models\Listing;

class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $ids = FavoriteListing::idsForUser((int) $request->user()->getKey());

        $paginator = Listing::query()
            ->whereIn('id', $ids)
            ->whereIn('status', ['active', 'sold'])
            ->with(['category:id,name', 'media'])
            ->latest('id')
            ->paginate(20);

        return response()->json(ListingCollection::make($paginator, $request));
    }

    public function toggle(Request $request, Listing $listing): JsonResponse
    {
        abort_unless($listing->isVisibleTo($request->user()), 404);

        $isFavorite = FavoriteListing::toggleForUser((int) $request->user()->getKey(), (int) $listing->getKey());

        return response()->json(['is_favorite' => $isFavorite]);
    }
}
