<?php

declare(strict_types=1);

namespace Modules\Store\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $freeOver = $this->getAttribute('free_delivery_over');

        return [
            'id' => (int) $this->getKey(),
            'type' => (string) $this->getAttribute('type'),
            'name' => (string) $this->getAttribute('name'),
            'description' => $this->getAttribute('description'),
            'phone' => (string) $this->getAttribute('phone'),
            'categories' => array_map(static fn (string $key): string => __('store::messages.category_'.$key), (array) $this->getAttribute('categories')),
            'city' => (string) $this->getAttribute('city'),
            'district' => (string) $this->getAttribute('district'),
            'address' => (string) $this->getAttribute('address'),
            'cover_url' => $this->coverUrl(),
            'currency' => (string) $this->getAttribute('currency'),
            'minimum_order' => (float) $this->getAttribute('minimum_order'),
            'delivery_fee' => (float) $this->getAttribute('delivery_fee'),
            'free_delivery_over' => $freeOver !== null ? (float) $freeOver : null,
            'delivery_minutes' => (int) $this->getAttribute('delivery_minutes'),
            'delivery_district_ids' => $this->deliveryDistrictIds(),
            'payment_methods' => $this->paymentMethods(),
            'is_open' => $this->isOpen(),
            'availability' => $this->availabilityLabel(),
            'rating' => (float) $this->getAttribute('rating_average'),
            'rating_count' => (int) $this->getAttribute('rating_count'),
            'web_url' => route('stores.show', $this->resource),
        ];
    }
}
