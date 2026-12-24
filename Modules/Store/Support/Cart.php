<?php

declare(strict_types=1);

namespace Modules\Store\Support;

use Illuminate\Contracts\Session\Session;

final class Cart
{
    private const KEY = 'store_carts';

    public function __construct(private readonly Session $session) {}

    public function lines(int $storeId): array
    {
        return $this->carts()[$storeId] ?? [];
    }

    public function add(int $storeId, array $line): void
    {
        $lines = $this->lines($storeId);
        $key = BasketLine::key($line);
        $quantity = $line['quantity'] + ($lines[$key]['quantity'] ?? 0);

        if (! isset($lines[$key]) && count($lines) >= (int) config('store.max_lines')) {
            return;
        }

        $lines[$key] = [...$line, 'quantity' => min($quantity, (int) config('store.max_quantity'))];
        $this->replace($storeId, $lines);
    }

    public function setQuantity(int $storeId, string $key, int $quantity): void
    {
        $lines = $this->lines($storeId);

        if (! isset($lines[$key])) {
            return;
        }

        if ($quantity < 1) {
            unset($lines[$key]);
        } else {
            $lines[$key]['quantity'] = min($quantity, (int) config('store.max_quantity'));
        }

        $this->replace($storeId, $lines);
    }

    public function replace(int $storeId, array $lines): void
    {
        $carts = $this->carts();

        if ($lines === []) {
            unset($carts[$storeId]);
        } else {
            $carts[$storeId] = $lines;
        }

        $this->session->put(self::KEY, $carts);
    }

    public function clear(int $storeId): void
    {
        $this->replace($storeId, []);
    }

    public function storeIds(): array
    {
        return array_keys($this->carts());
    }

    public function count(): int
    {
        return array_sum(array_map(static fn (array $lines): int => array_sum(array_column($lines, 'quantity')), $this->carts()));
    }

    private function carts(): array
    {
        return (array) $this->session->get(self::KEY, []);
    }
}
