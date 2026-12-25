<?php

declare(strict_types=1);

namespace Modules\Store\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class StoreOrderItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_order_id',
        'store_product_id',
        'name',
        'unit',
        'choices',
        'unit_price',
        'quantity',
        'total',
        'note',
    ];

    protected $casts = [
        'choices' => 'array',
        'unit_price' => 'decimal:2',
        'quantity' => 'integer',
        'total' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'store_order_id');
    }

    public static function bestSellers(Store $store, CarbonInterface $since, int $limit = 5): Collection
    {
        return static::query()
            ->whereIn('store_order_id', $store->orders()->delivered()->where('created_at', '>=', $since)->select('id'))
            ->toBase()
            ->selectRaw('store_product_id, (array_agg(name ORDER BY id DESC))[1] AS name, sum(quantity) AS quantity, sum(total) AS total')
            ->groupBy('store_product_id')
            ->orderByDesc('quantity')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    public function choicesLabel(): string
    {
        return implode(', ', array_column((array) $this->getAttribute('choices'), 'name'));
    }

    public function toBasketLine(): array
    {
        return [
            'product_id' => (int) $this->getAttribute('store_product_id'),
            'quantity' => (int) $this->getAttribute('quantity'),
            'choices' => array_column((array) $this->getAttribute('choices'), 'key'),
            'note' => $this->getAttribute('note'),
        ];
    }
}
