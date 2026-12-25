@extends('store::layouts.business', ['businessSection' => 'overview'])

@php
    $type = (string) $store->getAttribute('type');
    $sales = [
        [__('store::messages.revenue'), $report->money($report->total('revenue')), $report->change('revenue')],
        [__('store::messages.orders_total'), $report->total('orders'), $report->change('orders')],
        [__('store::messages.average_basket'), $report->money($report->averageBasket()), null],
        [__('store::messages.cancelled_total'), $report->total('cancelled'), null],
    ];
@endphp

@section('title', $store->getAttribute('name'))

@section('business_content')
<header class="panel-head">
    <div class="panel-head__text">
        <h1 class="title-page">{{ $store->getAttribute('name') }}</h1>
        <p class="text-muted">
            {{ __('store::messages.type_'.$type) }} ·
            {{ $store->isApproved() ? $store->availabilityLabel() : __('store::messages.store_status_'.$store->getAttribute('status')) }}
            @if($store->isApproved())
                · <a href="{{ route('stores.show', $store) }}" class="text-link">{{ __('store::messages.view_page') }}</a>
            @endif
        </p>
    </div>
    @include('store::business.partials.accepting')
</header>

@include('store::business.partials.setup')

@if($store->wasEverLive())
    <section class="metrics" data-live-region="{{ route('business.show', $store) }}">
        @include('store::business.partials.today')
    </section>

    <section class="card">
        <div class="card__head card__head--wrap">
            <h2 class="card__title">{{ __('store::messages.sales') }}</h2>
            <nav class="button-group" aria-label="{{ __('store::messages.sales') }}">
                @foreach(\Modules\Store\Support\SalesReport::PERIODS as $period)
                    <a href="{{ route('business.show', ['store' => $store, 'days' => $period]) }}" class="button-group__item" @if($report->period === $period) aria-current="true" @endif>{{ __('store::messages.last_days', ['count' => $period]) }}</a>
                @endforeach
            </nav>
        </div>
        <div class="card__body">
            <div class="metrics">
                @foreach($sales as [$label, $value, $change])
                    <div class="metric">
                        <span class="metric__label">{{ $label }}</span>
                        <span class="metric__value">{{ $value }}</span>
                        @if($change !== null)<span class="metric__note">{{ __('store::messages.change_since', ['change' => \Modules\Store\Support\SalesReport::changeLabel($change), 'count' => $report->period]) }}</span>@endif
                    </div>
                @endforeach
            </div>

            @if($report->total('revenue') > 0)
                @include('store::business.partials.chart')
            @else
                <p class="text-muted">{{ __('store::messages.no_sales') }}</p>
            @endif
        </div>
    </section>

    <div class="grid grid--halves">
        @if($report->total('revenue') > 0)
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">{{ __('store::messages.best_sellers') }}</h2>
                    <span class="text-meta">{{ __('store::messages.last_days', ['count' => $report->period]) }}</span>
                </div>
                <ol class="line-list">
                    @foreach($report->bestSellers() as $item)
                        <li class="line-list__item">
                            <span class="line-list__name">{{ $item->name }}</span>
                            <span class="text-meta">{{ __('store::messages.sold_count', ['count' => $item->quantity]) }}</span>
                            <span class="line-list__amount">{{ $report->money(\Modules\Store\Support\Money::minor($item->total)) }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <div class="stack stack--loose">
            @if($shortages->isNotEmpty())
                <section class="card">
                    <div class="card__head">
                        <h2 class="card__title">{{ __('store::messages.shortages_'.$type) }}</h2>
                        <a href="{{ route('business.products.index', $store) }}" class="text-link">{{ __('site::messages.view_all') }}</a>
                    </div>
                    <ul class="line-list">
                        @foreach($shortages as $product)
                            <li class="line-list__item">
                                <a href="{{ route('business.products.edit', [$store, $product]) }}" class="line-list__name">{{ $product->getAttribute('name') }}</a>
                                <span class="badge {{ $product->isOrderable() ? 'badge--caution' : 'badge--critical' }}">{{ $product->shortageLabel() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if($reviews->isNotEmpty())
                <section class="card">
                    <div class="card__head">
                        <h2 class="card__title">{{ __('store::messages.reviews') }}</h2>
                        <a href="{{ route('business.reviews', $store) }}" class="text-link">{{ __('site::messages.view_all') }}</a>
                    </div>
                    <div class="card__body">
                        @foreach($reviews as $order)
                            @include('store::business.partials.review', ['order' => $order])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
@endif
@endsection
