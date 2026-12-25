<?php

declare(strict_types=1);

namespace Modules\Store\Models;

use App\Support\SearchText;
use App\Support\UserDirectory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Kktc\Support\KktcLocations;
use Modules\Store\Events\StoreOrderChanged;
use Modules\Store\Support\Basket;
use Modules\Store\Support\Money;

class StoreOrder extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PREPARING = 'preparing';

    public const STATUS_ON_THE_WAY = 'on_the_way';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_CASH = 'cash';

    public const PAYMENT_CARD = 'card';

    public const ACTOR_CUSTOMER = 'customer';

    public const ACTOR_STORE = 'store';

    public const ACTOR_SYSTEM = 'system';

    public const ACTOR_ADMIN = 'admin';

    private const OPEN_STATUSES = [self::STATUS_PENDING, self::STATUS_PREPARING, self::STATUS_ON_THE_WAY];

    private const CODE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected $fillable = [
        'code',
        'store_id',
        'user_id',
        'request_key',
        'status',
        'customer_name',
        'customer_phone',
        'city',
        'district_id',
        'district',
        'address',
        'payment_method',
        'currency',
        'subtotal',
        'delivery_fee',
        'total',
        'note',
        'locale',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'total' => 'decimal:2',
        'estimated_minutes' => 'integer',
        'accepted_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'rating' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public static function statuses(): array
    {
        return [...self::OPEN_STATUSES, self::STATUS_DELIVERED, self::STATUS_CANCELLED];
    }

    public static function paymentMethods(): array
    {
        return [self::PAYMENT_CASH, self::PAYMENT_CARD];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(StoreOrderItem::class)->orderBy('id');
    }

    public function scopePlacedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    public function scopeFinished(Builder $query): Builder
    {
        return $query->whereNotIn('status', self::OPEN_STATUSES);
    }

    public function scopeDelivered(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DELIVERED);
    }

    public function scopeMatching(Builder $query, string $term): Builder
    {
        $digits = (string) preg_replace('/\D/', '', $term);

        return $query->where(static fn (Builder $inner): Builder => $inner
            ->where('code', mb_strtoupper($term, 'UTF-8'))
            ->orWhereRaw(SearchText::column('customer_name').' LIKE ?', [SearchText::pattern($term)])
            ->when(strlen($digits) >= 4, static fn (Builder $phone): Builder => $phone
                ->orWhereRaw("regexp_replace(customer_phone, '\D', '', 'g') LIKE ?", ["%{$digits}%"])));
    }

    public static function place(Store $store, int $userId, array $details, array $lines): self
    {
        return DB::transaction(static function () use ($store, $userId, $details, $lines): self {
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['store-order:'.$userId]);
            $existing = static::query()->placedBy($userId)->where('request_key', $details['request_key'])->first();

            if ($existing instanceof self) {
                return $existing;
            }

            $basket = Basket::price(Store::lockForOrder((int) $store->getKey()), $lines);
            self::ensurePlaceable($basket, $userId, $details);
            $order = static::query()->create(self::attributesFor($basket, $userId, $details));
            $order->addItems($basket->lines);
            event(new StoreOrderChanged($order));

            return $order;
        });
    }

    public static function lastPlacedBy(int $userId): ?self
    {
        return static::query()->placedBy($userId)->latest('id')->first();
    }

    public static function paginateForCustomer(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return static::query()
            ->placedBy($userId)
            ->with(['store.media', 'items'])
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public static function openForStore(Store $store): Collection
    {
        return $store->orders()->open()->with('items')->orderBy('id')->get();
    }

    public static function historyForStore(Store $store, string $term = '', int $perPage = 20): LengthAwarePaginator
    {
        return $store->orders()
            ->finished()
            ->when($term !== '', static fn (Builder $query): Builder => $query->matching($term))
            ->with('items')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public static function ratingsForStore(Store $store, int $perPage = 20): LengthAwarePaginator
    {
        return $store->orders()->whereNotNull('rating')->latest('reviewed_at')->paginate($perPage)->withQueryString();
    }

    public static function dailyTotals(Store $store, CarbonInterface $since): Collection
    {
        return $store->orders()
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('created_at::date AS day')
            ->selectRaw('count(*) FILTER (WHERE status <> ?) AS orders', [self::STATUS_CANCELLED])
            ->selectRaw('count(*) FILTER (WHERE status = ?) AS delivered', [self::STATUS_DELIVERED])
            ->selectRaw('count(*) FILTER (WHERE status = ?) AS cancelled', [self::STATUS_CANCELLED])
            ->selectRaw('COALESCE(sum(total) FILTER (WHERE status = ?), 0) AS revenue', [self::STATUS_DELIVERED])
            ->groupByRaw('created_at::date')
            ->get()
            ->keyBy('day');
    }

    public static function reviewsForStore(Store $store, int $limit = 10): Collection
    {
        return $store->orders()->whereNotNull('rating')->whereNotNull('review')->latest('reviewed_at')->limit($limit)->get();
    }

    public static function openCountForCustomer(int $userId): int
    {
        return (int) static::query()->placedBy($userId)->open()->count();
    }

    public static function waitingCountsForOwner(int $userId): array
    {
        return static::query()
            ->waiting()
            ->whereIn('store_id', Store::query()->ownedBy($userId)->select('id'))
            ->toBase()
            ->selectRaw('store_id, count(*) AS waiting')
            ->groupBy('store_id')
            ->pluck('waiting', 'store_id')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();
    }

    public static function expireUnanswered(): void
    {
        static::query()
            ->waiting()
            ->where('created_at', '<', now()->subMinutes((int) config('store.accept_minutes')))
            ->get()
            ->each(static fn (self $order) => rescue(static fn () => $order->cancel(self::ACTOR_SYSTEM), report: false));
    }

    public static function releaseCustomer(int $userId): void
    {
        static::query()->placedBy($userId)->waiting()->get()->each(static fn (self $order) => $order->cancel(self::ACTOR_CUSTOMER));
        static::query()->placedBy($userId)->finished()->update(self::anonymousCustomer());
    }

    public function accept(int $minutes): void
    {
        $this->move([self::STATUS_PENDING], self::STATUS_PREPARING, ['accepted_at' => now(), 'estimated_minutes' => $minutes]);
    }

    public function dispatchCourier(): void
    {
        $this->move([self::STATUS_PREPARING], self::STATUS_ON_THE_WAY, ['dispatched_at' => now()]);
    }

    public function complete(): void
    {
        $this->move([self::STATUS_ON_THE_WAY], self::STATUS_DELIVERED, ['delivered_at' => now()]);
    }

    public function cancel(string $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($actor, $reason): void {
            $from = in_array($actor, [self::ACTOR_STORE, self::ACTOR_ADMIN], true) ? self::OPEN_STATUSES : [self::STATUS_PENDING];
            $this->move($from, self::STATUS_CANCELLED, [
                'cancelled_at' => now(),
                'cancelled_by' => $actor,
                'cancel_reason' => filled($reason) ? trim((string) $reason) : null,
            ]);

            foreach ($this->items as $item) {
                StoreProduct::returnStock((int) $item->getAttribute('store_product_id'), (int) $item->getAttribute('quantity'));
            }
        });
    }

    public function addReview(int $rating, ?string $text): void
    {
        $changes = ['rating' => $rating, 'review' => filled($text) ? trim((string) $text) : null, 'reviewed_at' => now()];
        $saved = static::query()
            ->whereKey($this->getKey())
            ->where('status', self::STATUS_DELIVERED)
            ->whereNull('rating')
            ->update($changes);

        if ($saved !== 1) {
            throw ValidationException::withMessages(['rating' => [__('store::messages.review_not_possible')]]);
        }

        $this->forceFill($changes)->syncOriginal();
        $this->store->refreshRating();
    }

    public function removeReviewText(): void
    {
        $this->forceFill(['review' => null])->save();
    }

    public function status(): string
    {
        return (string) $this->getAttribute('status');
    }

    public function statusLabel(): string
    {
        return __('store::messages.status_'.$this->status());
    }

    public function statusTone(): string
    {
        return match ($this->status()) {
            self::STATUS_DELIVERED => 'positive',
            self::STATUS_CANCELLED => 'critical',
            self::STATUS_PENDING => 'caution',
            default => 'accent',
        };
    }

    public function isPending(): bool
    {
        return $this->status() === self::STATUS_PENDING;
    }

    public function isOpen(): bool
    {
        return in_array($this->status(), self::OPEN_STATUSES, true);
    }

    public function isCancelled(): bool
    {
        return $this->status() === self::STATUS_CANCELLED;
    }

    public function canBeReviewed(): bool
    {
        return $this->status() === self::STATUS_DELIVERED && $this->getAttribute('rating') === null;
    }

    public function isPlacedBy(int $userId): bool
    {
        return (int) $this->getAttribute('user_id') === $userId;
    }

    public function expectedAt(): ?Carbon
    {
        $acceptedAt = $this->getAttribute('accepted_at');

        return $acceptedAt instanceof Carbon ? $acceptedAt->copy()->addMinutes((int) $this->getAttribute('estimated_minutes')) : null;
    }

    public function answerDueAt(): Carbon
    {
        return $this->getAttribute('created_at')->copy()->addMinutes((int) config('store.accept_minutes'));
    }

    public function cancellationLabel(?int $viewerId): string
    {
        $reason = (string) $this->getAttribute('cancel_reason');
        $actor = (string) $this->getAttribute('cancelled_by');

        return match (true) {
            $reason !== '' => $reason,
            $actor === self::ACTOR_CUSTOMER && $viewerId !== null && $this->isPlacedBy($viewerId) => __('store::messages.cancelled_by_you'),
            default => __('store::messages.cancelled_by_'.$actor),
        };
    }

    public function timeline(): array
    {
        $moments = [
            self::STATUS_PENDING => $this->getAttribute('created_at'),
            self::STATUS_PREPARING => $this->getAttribute('accepted_at'),
            self::STATUS_ON_THE_WAY => $this->getAttribute('dispatched_at'),
            self::STATUS_DELIVERED => $this->getAttribute('delivered_at'),
        ];

        return array_map(static fn (string $status): array => [
            'status' => $status,
            'label' => __('store::messages.step_'.$status),
            'at' => $moments[$status],
        ], array_keys($moments));
    }

    public function placeLabel(): string
    {
        return collect([$this->getAttribute('district'), $this->getAttribute('city')])->filter()->unique()->implode(', ');
    }

    public function money(string $attribute): string
    {
        return Money::label($this->getAttribute($attribute), (string) $this->getAttribute('currency'));
    }

    public function reviewerName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->getAttribute('customer_name'))) ?: [];
        $first = (string) array_shift($parts);
        $last = (string) array_pop($parts);

        return trim($first.' '.($last !== '' ? mb_substr($last, 0, 1).'.' : ''));
    }

    public function toBasketLines(): array
    {
        return $this->items->map(static fn (StoreOrderItem $item): array => $item->toBasketLine())->all();
    }

    private static function ensurePlaceable(Basket $basket, int $userId, array $details): void
    {
        $store = $basket->store;
        $problem = match (true) {
            $store->isOwnedBy($userId) => __('store::messages.own_store'),
            ! $store->isOpen() => __('store::messages.store_not_open'),
            self::openCountForCustomer($userId) >= (int) config('store.max_open_orders') => __('store::messages.too_many_orders'),
            $basket->isEmpty() => __('store::messages.cart_empty'),
            $basket->hasProblems() => __('store::messages.cart_changed'),
            $basket->missingForMinimum() > 0 => __('store::messages.minimum_not_met', ['amount' => Money::minorLabel($basket->missingForMinimum(), (string) $store->getAttribute('currency'))]),
            ! $store->deliversTo((int) $details['district_id']) => __('store::messages.no_delivery_there'),
            ! in_array($details['payment_method'], $store->paymentMethods(), true) => __('store::messages.payment_not_accepted'),
            $basket->total() !== (int) $details['total'] => __('store::messages.total_changed'),
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['cart' => [$problem]]);
        }
    }

    private static function attributesFor(Basket $basket, int $userId, array $details): array
    {
        $place = KktcLocations::resolve((int) $details['district_id']);

        return [
            'code' => self::freeCode(),
            'store_id' => (int) $basket->store->getKey(),
            'user_id' => $userId,
            'request_key' => $details['request_key'],
            'status' => self::STATUS_PENDING,
            'customer_name' => trim((string) $details['name']),
            'customer_phone' => trim((string) $details['phone']),
            'city' => (string) ($place['city'] ?? ''),
            'district_id' => (int) $details['district_id'],
            'district' => (string) ($place['district'] ?? ''),
            'address' => trim((string) $details['address']),
            'payment_method' => $details['payment_method'],
            'currency' => (string) $basket->store->getAttribute('currency'),
            'subtotal' => Money::decimal($basket->subtotal),
            'delivery_fee' => Money::decimal($basket->deliveryFee),
            'total' => Money::decimal($basket->total()),
            'note' => filled($details['note'] ?? null) ? trim((string) $details['note']) : null,
            'locale' => app()->getLocale(),
        ];
    }

    private function addItems(array $lines): void
    {
        foreach ($lines as $line) {
            if (! $line['product']->takeStock($line['quantity'])) {
                throw ValidationException::withMessages(['cart' => [__('store::messages.cart_changed')]]);
            }

            $this->items()->create([
                'store_product_id' => $line['product_id'],
                'name' => $line['name'],
                'unit' => $line['unit'],
                'choices' => $line['choices'],
                'unit_price' => Money::decimal($line['unit_price']),
                'quantity' => $line['quantity'],
                'total' => Money::decimal($line['total']),
                'note' => $line['note'],
            ]);
        }
    }

    private function move(array $from, string $to, array $values = []): void
    {
        DB::transaction(function () use ($from, $to, $values): void {
            $changes = ['status' => $to, ...$values];

            if ($to === self::STATUS_DELIVERED || $to === self::STATUS_CANCELLED) {
                $changes += UserDirectory::exists((int) $this->getAttribute('user_id')) ? [] : self::anonymousCustomer();
            }

            if (static::query()->whereKey($this->getKey())->whereIn('status', $from)->update($changes) !== 1) {
                throw ValidationException::withMessages(['order' => [__('store::messages.order_moved_on')]]);
            }

            $this->forceFill($changes)->syncOriginal();
            event(new StoreOrderChanged($this));
        });
    }

    private static function anonymousCustomer(): array
    {
        return ['customer_name' => '—', 'customer_phone' => '—', 'address' => '—', 'note' => null];
    }

    private static function freeCode(): string
    {
        do {
            $code = '';

            for ($index = 0; $index < 7; $index++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (static::query()->withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
