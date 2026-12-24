@extends('panel::layouts.panel', ['panelSection' => 'stores'])

@section('title', __('store::messages.my_stores'))

@php
    $tones = ['approved' => 'badge--positive', 'pending' => 'badge--caution', 'suspended' => 'badge--critical'];
@endphp

@section('panel_content')
<header class="panel-head">
    <div class="panel-head__text">
        <h1 class="title-page">{{ __('store::messages.my_stores') }}</h1>
        <p class="text-muted">{{ __('store::messages.my_stores_lead') }}</p>
    </div>
    @if($stores->isNotEmpty())
        <a href="{{ route('panel.stores.create') }}" class="button button--secondary"><x-ui.icon name="plus"/>{{ __('store::messages.new_store') }}</a>
    @endif
</header>

@if($stores->isNotEmpty())
    <section class="card">
        <div class="data-list">
            @foreach($stores as $store)
                @php($cover = $store->coverUrl())
                <article class="data-row">
                    <div class="data-row__media">
                        @if($cover)
                            <img src="{{ $cover }}" alt="" loading="lazy">
                        @else
                            <span class="listing-card__placeholder"><x-ui.icon :name="$store->isMarket() ? 'basket' : 'utensils'"/></span>
                        @endif
                    </div>
                    <div class="data-row__main">
                        <p class="data-row__title"><a href="{{ route('panel.stores.orders.index', $store) }}">{{ $store->getAttribute('name') }}</a></p>
                        <div class="data-row__meta">
                            <span class="badge {{ $tones[$store->getAttribute('status')] }}">{{ __('store::messages.store_status_'.$store->getAttribute('status')) }}</span>
                            <span>{{ trans_choice('store::messages.products_count', (int) $store->getAttribute('products_count'), ['count' => $store->getAttribute('products_count')]) }}</span>
                            <span>{{ trans_choice('store::messages.open_orders_count', (int) $store->getAttribute('open_orders_count'), ['count' => $store->getAttribute('open_orders_count')]) }}</span>
                        </div>
                    </div>
                    <div class="data-row__actions">
                        <a href="{{ route('panel.stores.products.index', $store) }}" class="button button--secondary button--small">{{ __('store::messages.products_'.$store->getAttribute('type')) }}</a>
                        <a href="{{ route('panel.stores.orders.index', $store) }}" class="button button--primary button--small">
                            {{ __('store::messages.orders') }}@if($store->getAttribute('waiting_orders_count') > 0) ({{ $store->getAttribute('waiting_orders_count') }})@endif
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@else
    <x-ui.empty-state icon="building" :title="__('store::messages.no_store_yet')" :text="__('store::messages.join_text')">
        <div class="row row--wrap">
            <a href="{{ route('panel.stores.create', ['type' => 'restaurant']) }}" class="button button--primary">{{ __('store::messages.add_restaurant') }}</a>
            <a href="{{ route('panel.stores.create', ['type' => 'market']) }}" class="button button--secondary">{{ __('store::messages.add_market') }}</a>
        </div>
    </x-ui.empty-state>
@endif
@endsection
