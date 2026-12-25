<?php

declare(strict_types=1);

namespace Modules\Store\Models;

use App\Support\SearchText;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Kktc\Support\KktcLocations;
use Modules\Listing\Models\Listing;
use Modules\Site\App\Support\LocalMedia;
use Modules\Store\Events\StoreStatusChanged;
use Modules\Store\Notifications\BusinessAccountOpened;
use Modules\Store\Support\Money;
use Modules\Store\Support\OpeningHours;
use Modules\User\App\Models\User;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Store extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity, SoftDeletes;

    public const TYPE_RESTAURANT = 'restaurant';

    public const TYPE_MARKET = 'market';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SUSPENDED = 'suspended';

    public const COVER = 'store-cover';

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'name',
        'slug',
        'description',
        'phone',
        'categories',
        'city',
        'district_id',
        'district',
        'address',
        'delivery_district_ids',
        'opening_hours',
        'currency',
        'minimum_order',
        'delivery_fee',
        'free_delivery_over',
        'delivery_minutes',
        'is_accepting_orders',
        'accepts_cash',
        'accepts_card',
        'locale',
        'approved_at',
        'review_note',
    ];

    protected $casts = [
        'categories' => 'array',
        'delivery_district_ids' => 'array',
        'opening_hours' => 'array',
        'minimum_order' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'free_delivery_over' => 'decimal:2',
        'delivery_minutes' => 'integer',
        'is_accepting_orders' => 'boolean',
        'accepts_cash' => 'boolean',
        'accepts_card' => 'boolean',
        'rating_average' => 'decimal:2',
        'rating_count' => 'integer',
        'approved_at' => 'datetime',
    ];

    public static function types(): array
    {
        return [self::TYPE_RESTAURANT, self::TYPE_MARKET];
    }

    public static function statuses(): array
    {
        return [self::STATUS_DRAFT, self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_SUSPENDED];
    }

    public static function categoriesFor(string $type): array
    {
        return (array) config('store.categories.'.$type, []);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(StoreSection::class)->orderBy('position')->orderBy('id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(StoreProduct::class)->orderBy('position')->orderBy('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeWithTotals(Builder $query): Builder
    {
        return $query
            ->withCount(['products', 'orders'])
            ->withSum(['orders as revenue' => static fn (Builder $orders): Builder => $orders->delivered()], 'total');
    }

    public function scopeDeliveringTo(Builder $query, int $districtId): Builder
    {
        return $query->whereJsonContains('delivery_district_ids', $districtId);
    }

    public function scopeOpenNow(Builder $query): Builder
    {
        [$sql, $bindings] = OpeningHours::openAtSql(now());

        return $query->where('is_accepting_orders', true)->whereRaw($sql, $bindings);
    }

    public function scopeOpenFirst(Builder $query): Builder
    {
        [$sql, $bindings] = OpeningHours::openAtSql(now());

        return $query->orderByRaw("(is_accepting_orders AND {$sql}) DESC", $bindings);
    }

    public function scopeMatching(Builder $query, string $term): Builder
    {
        $pattern = SearchText::pattern($term);

        return $query->where(static fn (Builder $inner): Builder => $inner
            ->whereRaw(SearchText::column('stores.name').' LIKE ?', [$pattern])
            ->orWhereHas('products', static fn (Builder $products): Builder => $products
                ->orderable()
                ->whereRaw(SearchText::column('store_products.name').' LIKE ?', [$pattern])));
    }

    public static function browse(string $type, array $filters = [], int $perPage = 24): LengthAwarePaginator
    {
        $term = trim((string) ($filters['q'] ?? ''));

        return static::query()
            ->with('media')
            ->approved()
            ->ofType($type)
            ->whereHas('products', static fn (Builder $products): Builder => $products->orderable())
            ->when($filters['category'] ?? null, static fn (Builder $query, string $category): Builder => $query->whereJsonContains('categories', $category))
            ->when($filters['district'] ?? null, static fn (Builder $query, int $districtId): Builder => $query->deliveringTo($districtId))
            ->when($filters['open'] ?? false, static fn (Builder $query): Builder => $query->openNow())
            ->when($term !== '', static fn (Builder $query): Builder => $query->matching($term))
            ->openFirst()
            ->orderByDesc('rating_average')
            ->orderByDesc('rating_count')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public static function ownedByUser(int $userId): Collection
    {
        return static::query()
            ->with('media')
            ->ownedBy($userId)
            ->withCount(self::counts())
            ->orderBy('id')
            ->get();
    }

    public function withCurrentCounts(): self
    {
        return $this->loadCount(self::counts());
    }

    public static function summariesByIds(array $ids): Collection
    {
        return static::query()->approved()->whereIn('id', $ids)->with('media')->get()->keyBy('id');
    }

    public static function pendingReviewCount(): int
    {
        return (int) static::query()->pending()->count();
    }

    public static function isOwner(int $userId): bool
    {
        return static::query()->ownedBy($userId)->exists();
    }

    public static function namesOwnedBy(int $userId): Collection
    {
        return static::query()->ownedBy($userId)->orderBy('id')->get(['id', 'user_id', 'type', 'status', 'name']);
    }

    public static function register(array $account, array $business): self
    {
        return DB::transaction(static fn (): self => static::open(
            (int) User::registerFrom([...$account, 'phone' => $business['phone']])->getKey(),
            $business,
        ));
    }

    public static function openOnBehalf(array $owner, array $business): self
    {
        return DB::transaction(static function () use ($owner, $business): self {
            $user = User::findByEmail($owner['email']) ?? User::registerFrom([
                'name' => trim((string) $owner['name']),
                'email' => User::normalizeEmail($owner['email']),
                'password' => Str::password(),
                'phone' => $business['phone'],
            ]);
            $store = static::open((int) $user->getKey(), $business)->setRelation('owner', $user);

            if ($user->wasRecentlyCreated) {
                $user->notify((new BusinessAccountOpened((string) $store->getAttribute('name')))->locale((string) $store->getAttribute('locale')));
            }

            return $store;
        });
    }

    public static function open(int $userId, array $business): self
    {
        $place = self::place((int) $business['district_id']);
        $name = trim((string) $business['name']);

        return static::query()->create([
            ...$place,
            'user_id' => $userId,
            'type' => $business['type'],
            'status' => self::STATUS_DRAFT,
            'name' => $name,
            'slug' => self::freeSlug($name),
            'phone' => trim((string) $business['phone']),
            'categories' => [],
            'address' => trim((string) $business['address']),
            'delivery_district_ids' => [$place['district_id']],
            'opening_hours' => OpeningHours::everyDay('10:00', '22:00')->toArray(),
            'currency' => (string) config('store.currency'),
            'locale' => $business['locale'] ?? app()->getLocale(),
        ])->refresh();
    }

    public function setupSteps(): array
    {
        return [
            'details' => (array) $this->getAttribute('categories') !== [],
            'products' => $this->products()->orderable()->exists(),
        ];
    }

    public function isSetUp(): bool
    {
        return ! in_array(false, $this->setupSteps(), true);
    }

    public function submit(): void
    {
        if (! $this->isDraft()) {
            return;
        }

        if (! $this->isSetUp()) {
            throw ValidationException::withMessages(['store' => [__('store::messages.setup_incomplete')]]);
        }

        $this->changeStatus(self::STATUS_PENDING, ['review_note' => null]);
    }

    public function sendBack(string $note): void
    {
        if ($this->isPending()) {
            $this->changeStatus(self::STATUS_DRAFT, ['review_note' => trim($note)]);
        }
    }

    public function updateDetails(array $data): void
    {
        $this->fill([
            ...self::details($data),
            'opening_hours' => OpeningHours::from($data['opening_hours'])->toArray(),
            'locale' => app()->getLocale(),
        ])->save();
    }

    public static function lockForOrder(int $storeId): self
    {
        return static::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
    }

    public function productsByIds(array $ids): Collection
    {
        return $this->products()->withTrashed()->whereIn('id', array_unique($ids))->get()->keyBy('id');
    }

    public function menu(): Collection
    {
        $products = $this->products()->with('media')->get()->groupBy(static fn (StoreProduct $product): int => (int) $product->getAttribute('store_section_id'));

        return $this->sections()->get()
            ->map(static fn (StoreSection $section): array => [
                'id' => (int) $section->getKey(),
                'name' => (string) $section->getAttribute('name'),
                'section' => $section,
                'products' => $products->get((int) $section->getKey(), collect()),
            ])
            ->push([
                'id' => 0,
                'name' => __('store::messages.other_products'),
                'section' => null,
                'products' => $products->get(0, collect()),
            ]);
    }

    public function hours(): OpeningHours
    {
        return OpeningHours::from($this->getAttribute('opening_hours'));
    }

    public function isMarket(): bool
    {
        return $this->getAttribute('type') === self::TYPE_MARKET;
    }

    public function isDraft(): bool
    {
        return $this->getAttribute('status') === self::STATUS_DRAFT;
    }

    public function isPending(): bool
    {
        return $this->getAttribute('status') === self::STATUS_PENDING;
    }

    public function wasEverLive(): bool
    {
        return $this->getAttribute('approved_at') !== null;
    }

    public function isApproved(): bool
    {
        return $this->getAttribute('status') === self::STATUS_APPROVED;
    }

    public function canBeApproved(): bool
    {
        return ! $this->trashed() && ! $this->isApproved() && (! $this->isDraft() || $this->isSetUp());
    }

    public function isOwnedBy(?int $userId): bool
    {
        return $userId !== null && (int) $this->getAttribute('user_id') === $userId;
    }

    public function isOpen(?CarbonInterface $moment = null): bool
    {
        return $this->isApproved()
            && (bool) $this->getAttribute('is_accepting_orders')
            && $this->hours()->isOpenAt($moment ?? now());
    }

    public function availabilityLabel(): string
    {
        $hours = $this->hours();
        $closesAt = $hours->closesAt(now());

        if ($closesAt !== null) {
            return match (true) {
                ! (bool) $this->getAttribute('is_accepting_orders') => __('store::messages.not_accepting'),
                $hours->staysOpenAfterClosing(now()) => __('store::messages.open'),
                default => __('store::messages.open_until', ['time' => $closesAt]),
            };
        }

        $opening = $hours->opensAt(now());

        return match (true) {
            $opening === null => __('store::messages.closed'),
            $opening['is_today'] => __('store::messages.opens_at', ['time' => $opening['time']]),
            default => __('store::messages.opens_on', ['day' => __('store::messages.day_'.$opening['day']), 'time' => $opening['time']]),
        };
    }

    public function ratingLabel(): string
    {
        return number_format((float) $this->getAttribute('rating_average'), 1, app()->getLocale() === 'tr' ? ',' : '.');
    }

    public function deliveryDistrictIds(): array
    {
        return array_map(intval(...), (array) $this->getAttribute('delivery_district_ids'));
    }

    public function deliversTo(int $districtId): bool
    {
        return in_array($districtId, $this->deliveryDistrictIds(), true);
    }

    public function deliveryDistrictOptions(): array
    {
        $allowed = array_flip($this->deliveryDistrictIds());

        return array_filter(array_map(
            static fn (array $districts): array => array_intersect_key($districts, $allowed),
            KktcLocations::adminDistrictOptions(),
        ));
    }

    public function paymentMethods(): array
    {
        return array_values(array_filter([
            $this->getAttribute('accepts_cash') ? StoreOrder::PAYMENT_CASH : null,
            $this->getAttribute('accepts_card') ? StoreOrder::PAYMENT_CARD : null,
        ]));
    }

    public function deliveryFeeFor(int $subtotal): int
    {
        $freeOver = $this->getAttribute('free_delivery_over');

        return $freeOver !== null && $subtotal >= Money::minor($freeOver) ? 0 : Money::minor($this->getAttribute('delivery_fee'));
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia(self::COVER);

        return $media instanceof Media ? $media->getAvailableUrl([$conversion]) : null;
    }

    public function attachCover(string $path): void
    {
        $this->addMedia($path)
            ->usingFileName('cover-'.Str::lower(Str::random(8)).'.jpg')
            ->withCustomProperties(Listing::mediaCustomProperties())
            ->toMediaCollection(self::COVER);
        $this->unsetRelation('media');
    }

    public function approve(): void
    {
        $this->changeStatus(self::STATUS_APPROVED, ['approved_at' => $this->getAttribute('approved_at') ?? now(), 'review_note' => null]);
    }

    public function suspend(): void
    {
        $this->changeStatus(self::STATUS_SUSPENDED);
    }

    public function setAcceptingOrders(bool $accepting): void
    {
        $this->forceFill(['is_accepting_orders' => $accepting])->save();
    }

    public function refreshRating(): void
    {
        $ratings = $this->orders()->whereNotNull('rating');

        $this->forceFill([
            'rating_average' => round((float) (clone $ratings)->avg('rating'), 2),
            'rating_count' => (int) $ratings->count(),
        ])->saveQuietly();
    }

    public function close(): void
    {
        if ($this->orders()->open()->exists()) {
            throw ValidationException::withMessages(['store' => [__('store::messages.close_with_open_orders')]]);
        }

        $this->remove();
    }

    public static function closeForUser(int $userId): void
    {
        static::query()->ownedBy($userId)->get()->each(static fn (self $store) => $store->remove());
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COVER)->useDisk(LocalMedia::disk())->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')
            ->fit(Fit::Crop, 800, 450)
            ->format('webp')
            ->quality(78)
            ->performOnCollections(self::COVER)
            ->nonQueued();

        $this->addMediaConversion('wide')
            ->fit(Fit::Crop, 1600, 640)
            ->format('webp')
            ->quality(80)
            ->performOnCollections(self::COVER)
            ->nonQueued();
    }

    private function remove(): void
    {
        DB::transaction(function (): void {
            $this->orders()->open()->get()->each(static fn (StoreOrder $order) => $order->cancel(StoreOrder::ACTOR_STORE, __('store::messages.store_closed_down')));
            $this->products()->delete();
            $this->sections()->delete();
            $this->delete();
        });
    }

    private function changeStatus(string $status, array $values = []): void
    {
        if ($this->getAttribute('status') === $status) {
            return;
        }

        $this->forceFill(['status' => $status, ...$values])->save();
        event(new StoreStatusChanged($this));
    }

    private static function counts(): array
    {
        return [
            'products',
            'orders as waiting_orders_count' => static fn (Builder $orders): Builder => $orders->waiting(),
            'orders as open_orders_count' => static fn (Builder $orders): Builder => $orders->open(),
        ];
    }

    private static function details(array $data): array
    {
        return [
            ...self::place((int) $data['district_id']),
            'name' => trim((string) $data['name']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'phone' => trim((string) $data['phone']),
            'categories' => array_values($data['categories'] ?? []),
            'address' => trim((string) $data['address']),
            'delivery_district_ids' => array_values(array_unique(array_map(intval(...), $data['delivery_district_ids']))),
            'minimum_order' => $data['minimum_order'] ?? 0,
            'delivery_fee' => $data['delivery_fee'] ?? 0,
            'free_delivery_over' => $data['free_delivery_over'] ?? null,
            'delivery_minutes' => (int) $data['delivery_minutes'],
            'accepts_cash' => (bool) ($data['accepts_cash'] ?? false),
            'accepts_card' => (bool) ($data['accepts_card'] ?? false),
        ];
    }

    private static function place(int $districtId): array
    {
        $place = KktcLocations::resolve($districtId);

        if ($place === null) {
            throw ValidationException::withMessages(['district_id' => [__('kktc::web.village_required')]]);
        }

        return ['city' => $place['city'], 'district_id' => $place['district_id'], 'district' => $place['district']];
    }

    private static function freeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'store';
        $slug = $base;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(4));
        }

        return $slug;
    }
}
