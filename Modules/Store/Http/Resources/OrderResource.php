<?php

declare(strict_types=1);

namespace Modules\Store\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Store\Models\StoreOrderItem;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $store = $this->store;

        return [
            'code' => (string) $this->getAttribute('code'),
            'status' => $this->status(),
            'status_label' => $this->statusLabel(),
            'store' => [
                'id' => (int) $store->getKey(),
                'type' => (string) $store->getAttribute('type'),
                'name' => (string) $store->getAttribute('name'),
                'phone' => (string) $store->getAttribute('phone'),
                'cover_url' => $store->coverUrl(),
                'is_available' => ! $store->trashed() && $store->isApproved(),
            ],
            'customer' => [
                'name' => (string) $this->getAttribute('customer_name'),
                'phone' => (string) $this->getAttribute('customer_phone'),
                'place' => $this->placeLabel(),
                'address' => (string) $this->getAttribute('address'),
            ],
            'items' => $this->items->map(static fn (StoreOrderItem $item): array => [
                ...$item->toBasketLine(),
                'name' => (string) $item->getAttribute('name'),
                'unit' => $item->getAttribute('unit'),
                'choices_label' => $item->choicesLabel(),
                'total' => (float) $item->getAttribute('total'),
            ])->all(),
            'note' => $this->getAttribute('note'),
            'payment_method' => (string) $this->getAttribute('payment_method'),
            'currency' => (string) $this->getAttribute('currency'),
            'subtotal' => (float) $this->getAttribute('subtotal'),
            'delivery_fee' => (float) $this->getAttribute('delivery_fee'),
            'total' => (float) $this->getAttribute('total'),
            'timeline' => array_map(static fn (array $step): array => [...$step, 'at' => $step['at']?->toIso8601String()], $this->timeline()),
            'expected_at' => $this->expectedAt()?->toIso8601String(),
            'answer_due_at' => $this->isPending() ? $this->answerDueAt()->toIso8601String() : null,
            'cancellation' => $this->isCancelled() ? $this->cancellationLabel((int) $request->user()?->getAuthIdentifier()) : null,
            'is_open' => $this->isOpen(),
            'can_cancel' => $this->isPending(),
            'can_review' => $this->canBeReviewed(),
            'rating' => $this->getAttribute('rating'),
            'review' => $this->getAttribute('review'),
            'created_at' => $this->getAttribute('created_at')->toIso8601String(),
        ];
    }
}
