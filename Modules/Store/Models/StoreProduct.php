<?php

declare(strict_types=1);

namespace Modules\Store\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Listing\Models\Listing;
use Modules\Site\App\Support\LocalMedia;
use Modules\Store\Support\Money;
use Modules\Store\Support\ProductOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class StoreProduct extends Model implements HasMedia
{
    use InteractsWithMedia, SoftDeletes;

    public const PHOTO = 'store-product';

    protected $fillable = [
        'store_id',
        'store_section_id',
        'name',
        'description',
        'price',
        'unit',
        'stock',
        'is_available',
        'options',
        'position',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
        'is_available' => 'boolean',
        'options' => 'array',
        'position' => 'integer',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(StoreSection::class, 'store_section_id');
    }

    public function scopeOrderable(Builder $query): Builder
    {
        return $query
            ->where('is_available', true)
            ->where(static fn (Builder $stock): Builder => $stock->whereNull('stock')->orWhere('stock', '>', 0));
    }

    public static function runningOut(Store $store, int $limit = 5): Collection
    {
        return $store->products()
            ->where(static fn (Builder $query): Builder => $query
                ->where('is_available', false)
                ->orWhere('stock', '<=', (int) config('store.low_stock')))
            ->reorder()
            ->orderByRaw('(is_available AND stock > 0), name')
            ->limit($limit)
            ->get();
    }

    public static function publish(Store $store, array $data): self
    {
        return $store->products()->create([
            ...self::details($data),
            'position' => (int) $store->products()->max('position') + 1,
        ]);
    }

    public function revise(array $data): void
    {
        $this->update(self::details($data));
    }

    public function setAvailable(bool $available): void
    {
        $this->update(['is_available' => $available]);
    }

    public function setStock(?int $stock): void
    {
        $this->update(['stock' => $stock]);
    }

    public function optionGroups(): ProductOptions
    {
        return ProductOptions::from($this->getAttribute('options'));
    }

    public function isOrderable(): bool
    {
        return ! $this->trashed() && (bool) $this->getAttribute('is_available') && $this->hasStockFor(1);
    }

    public function hasStockFor(int $quantity): bool
    {
        $stock = $this->getAttribute('stock');

        return $stock === null || $stock >= $quantity;
    }

    public function takeStock(int $quantity): bool
    {
        if ($this->getAttribute('stock') === null) {
            return true;
        }

        return static::query()->whereKey($this->getKey())->where('stock', '>=', $quantity)->decrement('stock', $quantity) === 1;
    }

    public static function returnStock(int $productId, int $quantity): void
    {
        static::query()->whereKey($productId)->whereNotNull('stock')->increment('stock', $quantity);
    }

    public function shortageLabel(): string
    {
        $stock = $this->getAttribute('stock');

        return $this->getAttribute('is_available') && $stock > 0
            ? __('store::messages.stock_left', ['count' => $stock])
            : __('store::messages.sold_out');
    }

    public function priceLabel(): string
    {
        return Money::label($this->getAttribute('price'), (string) config('store.currency'));
    }

    public function photoUrl(): ?string
    {
        $media = $this->getFirstMedia(self::PHOTO);

        return $media instanceof Media ? $media->getAvailableUrl(['thumb']) : null;
    }

    public function attachPhoto(string $path): void
    {
        $this->addMedia($path)
            ->usingFileName('product-'.Str::lower(Str::random(8)).'.jpg')
            ->withCustomProperties(Listing::mediaCustomProperties())
            ->toMediaCollection(self::PHOTO);
        $this->unsetRelation('media');
    }

    public function removePhoto(): void
    {
        $this->clearMediaCollection(self::PHOTO);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PHOTO)->useDisk(LocalMedia::disk())->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 480, 480)
            ->format('webp')
            ->quality(78)
            ->performOnCollections(self::PHOTO)
            ->nonQueued();
    }

    private static function details(array $data): array
    {
        return [
            'store_section_id' => $data['store_section_id'] ?? null,
            'name' => trim((string) $data['name']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'price' => $data['price'],
            'unit' => filled($data['unit'] ?? null) ? trim((string) $data['unit']) : null,
            'stock' => $data['stock'] ?? null,
            'is_available' => (bool) ($data['is_available'] ?? false),
            'options' => ProductOptions::fromForm((array) ($data['options'] ?? []))->toArray(),
        ];
    }
}
