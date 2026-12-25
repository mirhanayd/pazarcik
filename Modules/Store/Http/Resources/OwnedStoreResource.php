<?php

declare(strict_types=1);

namespace Modules\Store\Http\Resources;

use Illuminate\Http\Request;

class OwnedStoreResource extends StoreResource
{
    public function toArray(Request $request): array
    {
        $status = (string) $this->getAttribute('status');

        return [
            ...parent::toArray($request),
            'status' => $status,
            'status_label' => __('store::messages.store_status_'.$status),
            'status_hint' => $this->isDraft() || $this->isApproved() ? null : __('store::messages.store_status_'.$status.'_hint'),
            'was_ever_live' => $this->wasEverLive(),
            'setup' => $this->isDraft() ? $this->setupSteps() : null,
            'review_note' => $this->getAttribute('review_note'),
            'is_accepting_orders' => (bool) $this->getAttribute('is_accepting_orders'),
            'waiting_orders' => (int) $this->getAttribute('waiting_orders_count'),
            'open_orders' => (int) $this->getAttribute('open_orders_count'),
            'links' => [
                'settings' => route('business.settings', $this->resource),
                'products' => route('business.products.index', $this->resource),
                'new_product' => route('business.products.create', $this->resource),
            ],
        ];
    }
}
