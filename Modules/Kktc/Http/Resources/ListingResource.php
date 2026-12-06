<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Listing\Models\Listing;
use Modules\Listing\Support\ListingImageViewData;

/**
 * @mixin Listing
 */
class ListingResource extends JsonResource
{
    /** Liste görünümünde sadece kapak görseli; detayda tüm galeri. */
    private bool $detailed = false;

    /** @var array<int, true> */
    private array $favoriteIds = [];

    public function detailed(bool $detailed = true): static
    {
        $this->detailed = $detailed;

        return $this;
    }

    /** @param list<int> $ids */
    public function withFavoriteIds(array $ids): static
    {
        $this->favoriteIds = array_fill_keys($ids, true);

        return $this;
    }

    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $isOwner = $viewer !== null && (int) $this->user_id === (int) $viewer->getKey();

        return [
            'id' => (int) $this->getKey(),
            'slug' => (string) $this->slug,
            'title' => (string) $this->title,
            'description' => $this->when($this->detailed, fn (): string => (string) $this->description),
            'price' => $this->price !== null ? (float) $this->price : null,
            'currency' => (string) ($this->currency ?: 'TRY'),
            'status' => $this->statusValue(),
            'condition' => $this->item_condition,
            'is_featured' => (bool) $this->is_featured,
            'view_count' => (int) $this->view_count,
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category ? [
                'id' => (int) $this->category->getKey(),
                'name' => (string) $this->category->name,
            ] : null),
            'location' => [
                'city' => $this->city,
                'district_id' => $this->district_id !== null ? (int) $this->district_id : null,
                'district' => $this->district,
                'neighborhood_id' => $this->neighborhood_id !== null ? (int) $this->neighborhood_id : null,
                'neighborhood' => $this->neighborhood,
                // Satıcının tam konumunu vermemek için koordinat 2 haneye (~1 km) yuvarlanır.
                'approx_lat' => $this->latitude !== null ? round((float) $this->latitude, 2) : null,
                'approx_lng' => $this->longitude !== null ? round((float) $this->longitude, 2) : null,
            ],
            'cover_url' => $this->primaryImageUrl('card', 'mobile'),
            'images' => $this->when($this->detailed, fn (): array => collect($this->galleryImageData())
                ->map(static fn (array $image): array => [
                    'thumb' => ListingImageViewData::pickUrl($image['thumb'] ?? null, 'mobile'),
                    'url' => ListingImageViewData::pickUrl($image['gallery'] ?? null, 'mobile'),
                    'url_large' => ListingImageViewData::pickUrl($image['gallery'] ?? null, 'desktop'),
                ])->all()),
            'seller' => $this->whenLoaded('user', fn (): ?UserResource => $this->user ? new UserResource($this->user) : null),
            'is_owner' => $isOwner,
            'is_favorite' => isset($this->favoriteIds[(int) $this->getKey()]),
            'contact_phone' => $this->when(
                $this->detailed && ($isOwner || $this->canRevealContactTo($viewer)),
                fn (): ?string => $this->contact_phone ?: null,
            ),
            'moderation_status' => $this->when($isOwner, fn (): ?string => $this->moderation_status),
            'web_url' => route('listings.show', $this->getKey()),
            'created_at' => $this->created_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
