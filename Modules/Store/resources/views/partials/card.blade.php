@php
    $cover = $store->coverUrl();
    $isOpen = $store->isOpen();
    $currency = (string) $store->getAttribute('currency');
    $fee = (float) $store->getAttribute('delivery_fee');
    $minimum = (float) $store->getAttribute('minimum_order');
@endphp

<a href="{{ route('stores.show', $store) }}" class="store-card {{ $isOpen ? '' : 'is-closed' }}">
    <span class="store-card__media">
        @if($cover)
            <img src="{{ $cover }}" alt="" width="800" height="450" loading="lazy" decoding="async">
        @else
            <span class="listing-card__placeholder"><x-ui.icon :name="$store->isMarket() ? 'basket' : 'utensils'"/></span>
        @endif
        @unless($isOpen)
            <span class="store-card__flag"><span class="badge">{{ $store->availabilityLabel() }}</span></span>
        @endunless
    </span>
    <span class="store-card__body">
        <span class="row row--between">
            <strong class="store-card__name text-clamp-1">{{ $store->getAttribute('name') }}</strong>
            @if($store->getAttribute('rating_count') > 0)
                <span class="store-card__rating"><x-ui.icon name="star"/>{{ number_format((float) $store->getAttribute('rating_average'), 1) }}</span>
            @endif
        </span>
        <span class="text-meta text-clamp-1">{{ collect($store->getAttribute('categories'))->map(fn (string $key): string => __('store::messages.category_'.$key))->implode(' · ') }}</span>
        <span class="store-card__meta">
            <span>{{ __('store::messages.minutes', ['count' => $store->getAttribute('delivery_minutes')]) }}</span>
            <span>{{ $fee > 0 ? __('store::messages.delivery_costs', ['amount' => \Modules\Store\Support\Money::label($fee, $currency)]) : __('store::messages.free_delivery') }}</span>
            @if($minimum > 0)
                <span>{{ __('store::messages.minimum_is', ['amount' => \Modules\Store\Support\Money::label($minimum, $currency)]) }}</span>
            @endif
        </span>
    </span>
</a>
