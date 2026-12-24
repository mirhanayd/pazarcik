@extends('panel::layouts.panel', ['panelSection' => 'orders'])

@section('title', __('store::messages.my_orders'))

@php
    $tones = ['positive' => 'badge--positive', 'critical' => 'badge--critical', 'caution' => 'badge--caution', 'accent' => 'badge--accent'];
@endphp

@section('panel_content')
<header class="panel-head">
    <h1 class="title-page">{{ __('store::messages.my_orders') }}</h1>
</header>

@if($orders->isNotEmpty())
    <section class="card">
        <div class="data-list">
            @foreach($orders as $order)
                @php($cover = $order->store->coverUrl())
                <article class="data-row">
                    <div class="data-row__media">
                        @if($cover)
                            <img src="{{ $cover }}" alt="" loading="lazy">
                        @else
                            <span class="listing-card__placeholder"><x-ui.icon :name="$order->store->isMarket() ? 'basket' : 'utensils'"/></span>
                        @endif
                    </div>
                    <div class="data-row__main">
                        <p class="data-row__title"><a href="{{ route('panel.orders.show', $order) }}">{{ $order->store->getAttribute('name') }}</a></p>
                        <p class="text-muted text-clamp-1">{{ $order->items->map(fn ($item): string => $item->getAttribute('quantity').'× '.$item->getAttribute('name'))->implode(', ') }}</p>
                        <div class="data-row__meta">
                            <span class="badge {{ $tones[$order->statusTone()] }}">{{ $order->statusLabel() }}</span>
                            <span>{{ $order->money('total') }}</span>
                            <time datetime="{{ $order->getAttribute('created_at')->toIso8601String() }}">{{ $order->getAttribute('created_at')->isoFormat('D MMM HH:mm') }}</time>
                        </div>
                    </div>
                    <div class="data-row__actions">
                        <a href="{{ route('panel.orders.show', $order) }}" class="button button--secondary button--small">{{ $order->canBeReviewed() ? __('store::messages.rate') : __('store::messages.details') }}</a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{ $orders->links('components.pagination') }}
@else
    <x-ui.empty-state icon="bag" :title="__('store::messages.no_orders')" :text="__('store::messages.no_orders_hint')">
        <div class="row row--wrap">
            <a href="{{ route('stores.restaurants') }}" class="button button--secondary">{{ __('store::messages.title_restaurant') }}</a>
            <a href="{{ route('stores.markets') }}" class="button button--secondary">{{ __('store::messages.title_market') }}</a>
        </div>
    </x-ui.empty-state>
@endif
@endsection
