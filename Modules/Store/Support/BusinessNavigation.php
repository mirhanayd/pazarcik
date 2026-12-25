<?php

declare(strict_types=1);

namespace Modules\Store\Support;

use Illuminate\Support\Collection;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;

final class BusinessNavigation
{
    private function __construct(
        public readonly Store $store,
        public readonly string $section,
        public readonly Collection $stores,
        private readonly array $waiting,
    ) {}

    public static function for(Store $store, string $section): self
    {
        $ownerId = (int) $store->getAttribute('user_id');

        return new self($store, $section, Store::namesOwnedBy($ownerId), StoreOrder::waitingCountsForOwner($ownerId));
    }

    public function items(): array
    {
        $type = (string) $this->store->getAttribute('type');

        return [
            ['key' => 'overview', 'label' => __('store::messages.overview'), 'icon' => 'chart', 'url' => route('business.show', $this->store), 'count' => 0],
            ['key' => 'orders', 'label' => __('store::messages.orders'), 'icon' => 'bag', 'url' => route('business.orders.index', $this->store), 'count' => $this->waiting($this->store)],
            ['key' => 'products', 'label' => __('store::messages.products_'.$type), 'icon' => $this->store->isMarket() ? 'basket' : 'utensils', 'url' => route('business.products.index', $this->store), 'count' => 0],
            ['key' => 'history', 'label' => __('store::messages.history'), 'icon' => 'clock', 'url' => route('business.orders.history', $this->store), 'count' => 0],
            ['key' => 'reviews', 'label' => __('store::messages.reviews'), 'icon' => 'star', 'url' => route('business.reviews', $this->store), 'count' => 0],
            ['key' => 'settings', 'label' => __('store::messages.settings'), 'icon' => 'settings', 'url' => route('business.settings', $this->store), 'count' => 0],
        ];
    }

    public function othersWaiting(): Collection
    {
        return $this->stores->filter(fn (Store $store): bool => ! $store->is($this->store) && $this->waiting($store) > 0);
    }

    public function waiting(?Store $store = null): int
    {
        return $store === null ? array_sum($this->waiting) : ($this->waiting[(int) $store->getKey()] ?? 0);
    }
}
