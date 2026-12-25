<?php

declare(strict_types=1);

namespace Modules\Store\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreProduct;
use Modules\Store\Support\SalesReport;

class OverviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $today = $this->today();

        return [
            'today' => [
                'orders' => $today['orders'],
                'delivered' => $today['delivered'],
                'revenue' => $today['revenue'] / 100,
            ],
            'sales' => [
                'period' => $this->period,
                'periods' => SalesReport::PERIODS,
                'revenue' => $this->total('revenue') / 100,
                'revenue_change' => $this->changeSinceLabel('revenue'),
                'orders' => $this->total('orders'),
                'orders_change' => $this->changeSinceLabel('orders'),
                'average_basket' => $this->averageBasket() / 100,
                'cancelled' => $this->total('cancelled'),
                'ticks' => array_map(static fn (int $tick): float => $tick / 100, $this->ticks()),
                'days' => array_map(fn (array $day, int $index): array => [
                    'name' => $day['date']->isoFormat('D MMMM dddd'),
                    'label' => $this->axisLabel($index),
                    'orders' => $day['orders'],
                    'revenue' => $day['revenue'] / 100,
                    'height' => $this->heightOf($day),
                ], $this->days, array_keys($this->days)),
            ],
            'best_sellers' => $this->bestSellers()->map(static fn (object $item): array => [
                'name' => (string) $item->name,
                'quantity' => (int) $item->quantity,
                'total' => (float) $item->total,
            ])->all(),
            'shortages' => StoreProduct::runningOut($this->store)->map(static fn (StoreProduct $product): array => [
                'id' => (int) $product->getKey(),
                'name' => (string) $product->getAttribute('name'),
                'label' => $product->shortageLabel(),
                'is_orderable' => $product->isOrderable(),
            ])->all(),
            'reviews' => StoreOrder::reviewsForStore($this->store, 3)->map(static fn (StoreOrder $order): array => [
                'code' => (string) $order->getAttribute('code'),
                'author' => $order->reviewerName(),
                'rating' => (int) $order->getAttribute('rating'),
                'review' => $order->getAttribute('review'),
                'at' => $order->getAttribute('reviewed_at')->toIso8601String(),
            ])->all(),
        ];
    }
}
