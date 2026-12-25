@extends('site::layouts.app')

@section('title', $store->getAttribute('name'))
@section('description', $store->getAttribute('description') ?: __('store::messages.lead_'.$store->getAttribute('type')))
@section('service', $store->getAttribute('type'))

@php
    $cover = $store->coverUrl('wide');
    $currency = (string) $store->getAttribute('currency');
    $money = static fn (mixed $amount): string => \Modules\Store\Support\Money::label($amount, $currency);
    $hours = $store->hours();
    $freeOver = $store->getAttribute('free_delivery_over');
    $canOrder = $store->isApproved();
    $hasFilter = $store->isMarket() || $menu->sum(static fn (array $section): int => $section['products']->count()) > 20;
    $hasSections = $menu->count() > 1;
@endphp

@if($cover)
    @section('og_image', $cover)
@endif

@section('content')
<div class="shell shell--wide page">
    <div class="stack stack--loose">
        @if($cover)
            <img src="{{ $cover }}" alt="" class="store-cover" width="1600" height="640">
        @endif

        <header class="stack stack--tight">
            <div class="row row--wrap">
                <h1 class="title-page">{{ $store->getAttribute('name') }}</h1>
                @if($store->isOpen())
                    <span class="badge badge--positive">{{ $store->availabilityLabel() }}</span>
                @else
                    <span class="badge badge--caution">{{ $store->isApproved() ? $store->availabilityLabel() : __('store::messages.store_status_'.$store->getAttribute('status')) }}</span>
                @endif
            </div>
            <p class="text-muted">
                {{ collect($store->getAttribute('categories'))->map(fn (string $key): string => __('store::messages.category_'.$key))->implode(' · ') }}
            </p>
            @if($store->getAttribute('rating_count') > 0)
                <x-ui.rating :average="$store->getAttribute('rating_average')" :total="$store->getAttribute('rating_count')"/>
            @endif
            @if(filled($store->getAttribute('description')))
                <p class="text-body">{{ $store->getAttribute('description') }}</p>
            @endif
            <div class="data-row__meta">
                <span class="data-row__metric"><x-ui.icon name="clock"/>{{ __('store::messages.minutes', ['count' => $store->getAttribute('delivery_minutes')]) }}</span>
                <span class="data-row__metric"><x-ui.icon name="truck"/>{{ (float) $store->getAttribute('delivery_fee') > 0 ? __('store::messages.delivery_costs', ['amount' => $money($store->getAttribute('delivery_fee'))]) : __('store::messages.free_delivery') }}</span>
                @if($freeOver !== null && (float) $store->getAttribute('delivery_fee') > 0)
                    <span class="data-row__metric">{{ __('store::messages.free_over', ['amount' => $money($freeOver)]) }}</span>
                @endif
                @if((float) $store->getAttribute('minimum_order') > 0)
                    <span class="data-row__metric"><x-ui.icon name="bag"/>{{ __('store::messages.minimum_is', ['amount' => $money($store->getAttribute('minimum_order'))]) }}</span>
                @endif
                <a href="tel:{{ preg_replace('/[^+0-9]/', '', (string) $store->getAttribute('phone')) }}" class="data-row__metric"><x-ui.icon name="phone"/>{{ $store->getAttribute('phone') }}</a>
            </div>
        </header>

        @if($districtId !== null && ! $store->deliversTo($districtId))
            <div class="alert alert--caution" role="status">
                <x-ui.icon name="map-pin"/>
                <span>{{ __('store::messages.not_delivering_to', ['place' => \Modules\Store\Support\DeliveryPlace::nameOf($districtId)]) }}</span>
            </div>
        @endif

        <div class="grid grid--split" data-cart-root>
            <div class="stack stack--loose">
                @if($menu->isEmpty())
                    <x-ui.empty-state :icon="$store->isMarket() ? 'basket' : 'utensils'" :title="__('store::messages.empty_menu')"/>
                @else
                    @if($hasFilter || $hasSections)
                    <div class="menu-tools">
                        @if($hasFilter)
                            <span class="input-affix">
                                <x-ui.icon name="search" class="input-affix__icon"/>
                                <label class="visually-hidden" for="product-filter">{{ __('store::messages.search_in_store') }}</label>
                                <input id="product-filter" type="search" class="input" placeholder="{{ __('store::messages.search_in_store') }}" autocomplete="off" data-product-filter>
                            </span>
                        @endif
                        @if($hasSections)
                            <nav class="scroller" aria-label="{{ __('store::messages.sections') }}">
                                @foreach($menu as $section)
                                    <a href="#section-{{ $section['id'] }}" class="pill">{{ $section['name'] }}</a>
                                @endforeach
                            </nav>
                        @endif
                    </div>
                    @endif

                    @foreach($menu as $section)
                        <section class="section menu-section" id="section-{{ $section['id'] }}" data-product-section>
                            <h2 class="title-section">{{ $section['name'] }}</h2>
                            <div class="card">
                                @foreach($section['products'] as $product)
                                    @include('store::partials.product', ['store' => $store, 'product' => $product, 'canOrder' => $canOrder])
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                @endif

                <section class="card">
                    <div class="card__head"><h2 class="card__title">{{ __('store::messages.about_store') }}</h2></div>
                    <div class="card__body">
                        <p class="text-body">{{ $store->getAttribute('address') }}, {{ $store->getAttribute('district') }}</p>
                        <dl class="spec-list">
                            @foreach(\Modules\Store\Support\OpeningHours::DAYS as $day)
                                @php($range = $hours->forDay($day))
                                <div class="spec-list__row">
                                    <dt class="spec-list__label">{{ __('store::messages.day_'.$day) }}</dt>
                                    <dd class="spec-list__value">{{ match (true) {
                                        $range === null => __('store::messages.closed'),
                                        $range['from'] === $range['to'] => __('store::messages.all_day'),
                                        default => $range['from'].' – '.$range['to'],
                                    } }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </section>

                @if($reviews->isNotEmpty())
                    <section class="card">
                        <div class="card__head"><h2 class="card__title">{{ __('store::messages.reviews') }}</h2></div>
                        <div class="card__body">
                            @foreach($reviews as $review)
                                <article class="review-item">
                                    <div class="review-item__head">
                                        <span class="review-item__author">{{ $review->reviewerName() }}</span>
                                        <x-ui.rating :average="$review->getAttribute('rating')" :total="1" :show-count="false"/>
                                        <time class="text-meta" datetime="{{ $review->getAttribute('reviewed_at')->toIso8601String() }}">{{ $review->getAttribute('reviewed_at')->diffForHumans(short: true) }}</time>
                                    </div>
                                    <p class="review-item__body">{{ $review->getAttribute('review') }}</p>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <aside class="sticky-aside" data-cart aria-live="polite">
                @include('store::partials.cart', ['store' => $store, 'basket' => $basket, 'checkout' => false])
            </aside>
        </div>
    </div>
</div>
@endsection
