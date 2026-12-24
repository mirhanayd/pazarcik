<?php

declare(strict_types=1);

namespace Modules\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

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
