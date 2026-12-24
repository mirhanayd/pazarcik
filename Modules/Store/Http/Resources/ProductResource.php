<?php

declare(strict_types=1);

namespace Modules\Store\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->getKey(),
            'name' => (string) $this->getAttribute('name'),
            'description' => $this->getAttribute('description'),
            'price' => (float) $this->getAttribute('price'),
            'unit' => $this->getAttribute('unit'),
            'photo_url' => $this->photoUrl(),
            'is_available' => (bool) $this->getAttribute('is_available'),
            'is_orderable' => $this->isOrderable(),
            'stock' => $this->getAttribute('stock'),
            'options' => array_map(static fn (array $group): array => [
                ...$group,
                'choices' => array_map(static fn (array $choice): array => [...$choice, 'price' => (float) $choice['price']], $group['choices']),
            ], $this->optionGroups()->toArray()),
        ];
    }
}
