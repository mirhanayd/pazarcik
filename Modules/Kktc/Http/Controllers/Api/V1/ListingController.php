<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Category\Models\Category;
use Modules\Favorite\App\Models\FavoriteListing;
use Modules\Kktc\Http\Requests\ListingRequest;
use Modules\Kktc\Http\Resources\ListingCollection;
use Modules\Kktc\Http\Resources\ListingResource;
use Modules\Kktc\Http\Resources\UserResource;
use Modules\Kktc\Support\ImageSanitizer;
use Modules\Kktc\Support\KktcLocations;
use Modules\Listing\Models\Listing;
use Modules\User\App\Models\User;

class ListingController extends Controller
{
    private const LIST_RELATIONS = ['category:id,name', 'media'];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'city' => ['nullable', 'string', 'max:60'],
            'district_id' => ['nullable', 'integer'],
            'neighborhood_id' => ['nullable', 'integer'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['nullable', 'string', Rule::in(MetaController::CONDITIONS)],
            'free' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', Rule::in(['default', 'newest', 'price_asc', 'price_desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $categoryIds = isset($filters['category_id'])
            ? Category::listingFilterIds((int) $filters['category_id'])
            : null;

        $query = Listing::query()
            ->active()
            ->with(self::LIST_RELATIONS)
            ->forBrowseFilters([
                'search' => $filters['q'] ?? '',
                'city' => $filters['city'] ?? null,
                'min_price' => $filters['min_price'] ?? null,
                'max_price' => $filters['max_price'] ?? null,
                'category_ids' => $categoryIds,
            ])
            ->when(isset($filters['district_id']), fn (Builder $q): Builder => $q->where('district_id', (int) $filters['district_id']))
            ->when(isset($filters['neighborhood_id']), fn (Builder $q): Builder => $q->where('neighborhood_id', (int) $filters['neighborhood_id']))
            ->when(isset($filters['condition']), fn (Builder $q): Builder => $q->where('item_condition', $filters['condition']))
            ->when((bool) ($filters['free'] ?? false), fn (Builder $q): Builder => $q->where(fn (Builder $w): Builder => $w->whereNull('price')->orWhere('price', 0)))
            ->applyBrowseSort($filters['sort'] ?? 'default');

        return response()->json(ListingCollection::make(
            $query->paginate((int) ($filters['per_page'] ?? 20))->withQueryString(),
            $request,
        ));
    }

    public function show(Request $request, Listing $listing): JsonResponse
    {
        abort_unless($listing->isVisibleTo($request->user()), 404);

        $listing->loadDetail();
        $listing->load('user:id,name,avatar_url,created_at');
        $listing->trackViewBy($request->user()?->getKey());

        $favoriteIds = $request->user() ? FavoriteListing::idsForUser((int) $request->user()->getKey()) : [];

        return response()->json([
            'data' => (new ListingResource($listing))->detailed()->withFavoriteIds($favoriteIds)->resolve($request),
            'related' => $listing->relatedSuggestions(6)
                ->map(fn (Listing $related): array => (new ListingResource($related))->withFavoriteIds($favoriteIds)->resolve($request))
                ->values()
                ->all(),
        ]);
    }

    public function bySeller(Request $request, User $user): JsonResponse
    {
        return response()->json([
            'seller' => (new UserResource($user))->resolve($request),
            ...ListingCollection::make(Listing::paginatePublicForSeller((int) $user->getKey(), 20), $request),
        ]);
    }

    public function mine(Request $request): JsonResponse
    {
        $status = (string) $request->query('status', 'all');

        $paginator = Listing::query()
            ->ownedByUser($request->user()->getKey())
            ->with(self::LIST_RELATIONS)
            ->forPanelStatus($status)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            ...ListingCollection::make($paginator, $request),
            'counts' => Listing::panelStatusCountsForUser($request->user()->getKey()),
        ]);
    }

    public function store(ListingRequest $request): JsonResponse
    {
        $data = $request->validated();
        $location = $this->resolveLocation($data);
        $user = $request->user();

        $listing = DB::transaction(function () use ($data, $location, $user, $request): Listing {
            $listing = Listing::createFromFrontend([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'] ?? null,
                'currency' => $data['currency'] ?? null,
                'category_id' => (int) $data['category_id'],
                'contact_phone' => $data['contact_phone'] ?? null,
                'contact_email' => null,
                'country' => $location['country'],
                'city' => $location['city'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'expires_at' => now()->addDays((int) config('kktc.listing_expiry_days', 30)),
            ], $user->getKey());

            $listing->forceFill([
                'district_id' => $location['district_id'],
                'district' => $location['district'],
                'neighborhood_id' => $location['neighborhood_id'],
                'neighborhood' => $location['neighborhood'],
                'item_condition' => $data['condition'] ?? null,
            ])->save();

            $this->attachImages($listing, $request->file('images', []));

            return $listing;
        });

        $listing->refresh()->loadDetail();
        $listing->load('user:id,name,avatar_url,created_at');

        return response()->json([
            'data' => (new ListingResource($listing))->detailed()->resolve($request),
        ], 201);
    }

    public function update(ListingRequest $request, Listing $listing): JsonResponse
    {
        $listing->assertOwnedBy($request->user());
        $data = $request->validated();

        DB::transaction(function () use ($listing, $data, $request): void {
            $payload = collect($data)->only(['title', 'description', 'price', 'currency', 'category_id', 'contact_phone', 'latitude', 'longitude'])->all();

            if (array_key_exists('condition', $data)) {
                $payload['item_condition'] = $data['condition'];
            }

            if (isset($data['district_id'])) {
                $payload = [...$payload, ...$this->resolveLocation($data)];
            }

            $listing->forceFill($payload)->save();

            $removeIds = collect($data['remove_image_ids'] ?? [])->map(fn (mixed $id): int => (int) $id)->all();

            if ($removeIds !== []) {
                $listing->getMedia('listing-images')
                    ->filter(fn ($media): bool => in_array((int) $media->getKey(), $removeIds, true))
                    ->each->delete();
            }

            $newImages = $request->file('images', []);
            $remaining = $listing->getMedia('listing-images')->count() - count($removeIds);

            if ($remaining + count($newImages) > (int) config('kktc.max_images', 10)) {
                throw ValidationException::withMessages(['images' => [__('kktc::api.too_many_images', ['max' => config('kktc.max_images')])]]);
            }

            $this->attachImages($listing, $newImages);

            if ($listing->refresh()->getMedia('listing-images')->isEmpty()) {
                throw ValidationException::withMessages(['images' => [__('kktc::api.images_required')]]);
            }
        });

        $listing->refresh()->loadDetail();

        return response()->json(['data' => (new ListingResource($listing))->detailed()->resolve($request)]);
    }

    public function destroy(Request $request, Listing $listing): JsonResponse
    {
        $listing->assertOwnedBy($request->user());
        $listing->delete();

        return response()->json(['ok' => true]);
    }

    public function markSold(Request $request, Listing $listing): JsonResponse
    {
        $listing->assertOwnedBy($request->user());
        $listing->markAsSold();

        return response()->json(['data' => (new ListingResource($listing->refresh()))->resolve($request)]);
    }

    public function republish(Request $request, Listing $listing): JsonResponse
    {
        $listing->assertOwnedBy($request->user());
        $listing->republish();

        return response()->json(['data' => (new ListingResource($listing->refresh()))->resolve($request)]);
    }

    /** @return array{country:string,city:string,district_id:int,district:string,neighborhood_id:?int,neighborhood:?string} */
    private function resolveLocation(array $data): array
    {
        $location = KktcLocations::resolve(
            (int) $data['district_id'],
            isset($data['neighborhood_id']) ? (int) $data['neighborhood_id'] : null,
        );

        if ($location === null) {
            throw ValidationException::withMessages(['district_id' => [__('kktc::api.invalid_location')]]);
        }

        return $location;
    }

    /** @param array<int, UploadedFile> $files */
    private function attachImages(Listing $listing, array $files): void
    {
        foreach (array_values($files) as $index => $file) {
            $clean = ImageSanitizer::sanitize($file, "images.{$index}");

            try {
                $listing->attachListingImage($clean, Str::slug($listing->title ?: 'ilan').'-'.Str::random(8).'.jpg');
            } finally {
                @unlink($clean);
            }
        }
    }
}
