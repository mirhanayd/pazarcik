<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Str;
use Modules\Location\Models\District;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreProduct;
use Modules\Store\Support\Basket;
use Modules\Store\Support\OpeningHours;
use Modules\User\App\Models\User;

trait CreatesStores
{
    protected function village(string $name = 'Alsancak'): int
    {
        return (int) District::query()->where('name', $name)->firstOrFail()->getKey();
    }

    protected function storeDetails(array $changes = []): array
    {
        return [
            'type' => Store::TYPE_RESTAURANT,
            'name' => 'Girne Kebap Evi',
            'description' => 'Odun ateşinde kebap.',
            'phone' => '0392 815 00 00',
            'categories' => ['kebab', 'pide'],
            'district_id' => $this->village(),
            'address' => 'Atatürk Caddesi 12',
            'delivery_district_ids' => [$this->village(), $this->village('Lapta')],
            'minimum_order' => 200,
            'delivery_fee' => 40,
            'free_delivery_over' => 600,
            'delivery_minutes' => 40,
            'accepts_cash' => true,
            'accepts_card' => false,
            'opening_hours' => OpeningHours::everyDay('10:00', '22:00')->toArray(),
            ...$changes,
        ];
    }

    protected function openStore(?User $owner = null, array $changes = []): Store
    {
        $store = $this->draftStore($owner, $changes);
        $store->updateDetails($this->storeDetails($changes));
        $store->approve();

        return $store->refresh();
    }

    protected function draftStore(?User $owner = null, array $changes = []): Store
    {
        return Store::open((int) ($owner ?? User::factory()->create())->getKey(), $this->storeDetails($changes));
    }

    protected function product(Store $store, array $changes = []): StoreProduct
    {
        return StoreProduct::publish($store, ['name' => 'Adana Kebap', 'price' => '249.90', 'is_available' => true, ...$changes])->refresh();
    }

    protected function line(StoreProduct $product, int $quantity = 1, array $choices = []): array
    {
        return ['product_id' => (int) $product->getKey(), 'quantity' => $quantity, 'choices' => $choices, 'note' => null];
    }

    protected function delivery(Store $store, array $lines, array $changes = []): array
    {
        return [
            'name' => 'Mehmet Demir',
            'phone' => '0533 811 22 33',
            'district_id' => $this->village(),
            'address' => 'Sahil Yolu 5, daire 2',
            'payment_method' => 'cash',
            'note' => 'Zili çalmayın',
            'total' => Basket::price($store->refresh(), $lines)->total(),
            'request_key' => (string) Str::uuid(),
            ...$changes,
        ];
    }

    protected function placeOrder(Store $store, ?User $customer = null, array $changes = []): StoreOrder
    {
        $lines = [$this->line($store->products()->first() ?? $this->product($store))];

        return StoreOrder::place($store, (int) ($customer ?? User::factory()->create())->getKey(), $this->delivery($store, $lines, $changes), $lines);
    }
}
