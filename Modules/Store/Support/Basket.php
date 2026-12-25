<?php

declare(strict_types=1);

namespace Modules\Store\Support;

use Illuminate\Support\Collection;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreProduct;

final class Basket
{
    public const PROBLEM_UNAVAILABLE = 'unavailable';

    public const PROBLEM_STOCK = 'stock';

    public const PROBLEM_OPTIONS = 'options';

    private function __construct(
        public readonly Store $store,
        public readonly array $lines,
        public readonly int $subtotal,
        public readonly int $deliveryFee,
    ) {}

    public static function price(Store $store, array $lines): self
    {
        $products = $store->productsByIds(array_column($lines, 'product_id'));
        $requested = [];

        foreach ($lines as $line) {
            $requested[$line['product_id']] = ($requested[$line['product_id']] ?? 0) + $line['quantity'];
        }

        $priced = [];

        foreach ($lines as $key => $line) {
            $priced[] = self::priceLine((string) $key, $line, $products, $requested[$line['product_id']]);
        }

        $subtotal = array_sum(array_map(static fn (array $line): int => $line['problem'] === null ? $line['total'] : 0, $priced));

        return new self($store, $priced, $subtotal, $store->deliveryFeeFor($subtotal));
    }

    public function total(): int
    {
        return $this->subtotal + $this->deliveryFee;
    }

    public function count(): int
    {
        return array_sum(array_column($this->lines, 'quantity'));
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function hasProblems(): bool
    {
        return array_filter(array_column($this->lines, 'problem')) !== [];
    }

    public function missingForMinimum(): int
    {
        return max(0, Money::minor($this->store->getAttribute('minimum_order')) - $this->subtotal);
    }

    public function isReady(): bool
    {
        return ! $this->isEmpty() && ! $this->hasProblems() && $this->missingForMinimum() === 0;
    }

    private static function priceLine(string $key, array $line, Collection $products, int $requested): array
    {
        $product = $products->get($line['product_id']);
        $choices = $product instanceof StoreProduct ? $product->optionGroups()->resolve($line['choices']) : null;
        $unitPrice = $product instanceof StoreProduct
            ? Money::minor($product->getAttribute('price')) + array_sum(array_map(static fn (array $choice): int => Money::minor($choice['price']), $choices ?? []))
            : 0;

        return [
            'key' => $key,
            'product_id' => $line['product_id'],
            'product' => $product,
            'name' => $product instanceof StoreProduct ? (string) $product->getAttribute('name') : __('store::messages.removed_product'),
            'unit' => $product?->getAttribute('unit'),
            'choices' => $choices ?? [],
            'quantity' => $line['quantity'],
            'note' => $line['note'],
            'unit_price' => $unitPrice,
            'total' => $unitPrice * $line['quantity'],
            'problem' => self::problem($product, $choices, $requested),
        ];
    }

    private static function problem(?StoreProduct $product, ?array $choices, int $requested): ?string
    {
        return match (true) {
            $product === null, ! $product->isOrderable() => self::PROBLEM_UNAVAILABLE,
            $choices === null => self::PROBLEM_OPTIONS,
            ! $product->hasStockFor($requested) => self::PROBLEM_STOCK,
            default => null,
        };
    }
}
