<?php

declare(strict_types=1);

namespace Modules\Store\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreOrderItem;

final class SalesReport
{
    public const PERIODS = [7, 30];

    private const TICK_STEPS = [1, 2, 2.5, 5, 10];

    private function __construct(
        public readonly Store $store,
        public readonly int $period,
        public readonly array $days,
        private readonly array $earlierDays,
    ) {}

    public static function for(Store $store, int $period): self
    {
        $period = in_array($period, self::PERIODS, true) ? $period : self::PERIODS[0];
        $start = now()->startOfDay()->subDays(2 * $period - 1);
        $totals = StoreOrder::dailyTotals($store, $start);
        $days = array_map(static function (int $offset) use ($start, $totals): array {
            $date = $start->copy()->addDays($offset);
            $row = $totals->get($date->toDateString());

            return [
                'date' => $date,
                'orders' => (int) ($row->orders ?? 0),
                'delivered' => (int) ($row->delivered ?? 0),
                'cancelled' => (int) ($row->cancelled ?? 0),
                'revenue' => Money::minor($row->revenue ?? 0),
            ];
        }, range(0, 2 * $period - 1));

        return new self($store, $period, array_slice($days, $period), array_slice($days, 0, $period));
    }

    public function since(): CarbonInterface
    {
        return $this->days[0]['date'];
    }

    public function today(): array
    {
        return $this->days[$this->period - 1];
    }

    public function total(string $field): int
    {
        return array_sum(array_column($this->days, $field));
    }

    public function change(string $field): ?int
    {
        $before = array_sum(array_column($this->earlierDays, $field));

        return $before === 0 ? null : (int) round(($this->total($field) - $before) / $before * 100);
    }

    public function changeSinceLabel(string $field): ?string
    {
        $change = $this->change($field);

        return $change === null
            ? null
            : __('store::messages.change_since', ['change' => self::changeLabel($change), 'count' => $this->period]);
    }

    public static function changeLabel(int $change): string
    {
        $sign = match (true) {
            $change > 0 => '+',
            $change < 0 => '−',
            default => '',
        };
        $amount = abs($change);

        return $sign.(app()->getLocale() === 'tr' ? '%'.$amount : $amount.'%');
    }

    public function averageBasket(): int
    {
        $delivered = $this->total('delivered');

        return $delivered === 0 ? 0 : (int) round($this->total('revenue') / $delivered);
    }

    public function bestSellers(): Collection
    {
        return StoreOrderItem::bestSellers($this->store, $this->since());
    }

    public function money(int $minor): string
    {
        return Money::minorLabel($minor, (string) $this->store->getAttribute('currency'));
    }

    public function ticks(): array
    {
        $highest = max(1, max(array_column($this->days, 'revenue')) / 100);
        $rough = $highest / 3;
        $magnitude = 10 ** floor(log10($rough));
        $factor = collect(self::TICK_STEPS)->first(static fn (float $step): bool => $step * $magnitude >= $rough);
        $step = max(1, $factor * $magnitude);

        return array_map(static fn (int $index): int => (int) round($index * $step * 100), range(0, (int) ceil($highest / $step)));
    }

    public function dayName(array $day): string
    {
        return $day['date']->isoFormat(__('store::messages.day_format'));
    }

    public function axisLabel(int $index): string
    {
        $date = $this->days[$index]['date'];

        return match (true) {
            $this->period <= 7 => $date->isoFormat('ddd'),
            ($this->period - 1 - $index) % 7 === 0 => $date->isoFormat('D MMM'),
            default => '',
        };
    }

    public function heightOf(array $day): float
    {
        return round($day['revenue'] / max($this->ticks()) * 100, 2);
    }
}
