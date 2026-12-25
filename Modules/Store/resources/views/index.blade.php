@extends('site::layouts.app')

@section('title', __('store::messages.title_'.$type))
@section('description', __('store::messages.lead_'.$type))
@section('service', $type)

@php
    $link = static fn (array $changes): string => route($routeName, array_filter([
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'category' => $filters['category'],
        'open' => $filters['open'] ? 1 : null,
        ...$changes,
    ]));
@endphp

@section('content')
<div class="shell shell--wide page">
    <div class="stack stack--loose">
        <header class="panel-head">
            <div class="panel-head__text">
                <h1 class="title-page">{{ __('store::messages.title_'.$type) }}</h1>
                <p class="text-muted">{{ __('store::messages.lead_'.$type) }}</p>
            </div>

            <form method="GET" action="{{ route($routeName) }}" class="delivery-place" data-filter-form>
                @if($filters['q'] !== '')<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
                @if($filters['category'])<input type="hidden" name="category" value="{{ $filters['category'] }}">@endif
                @if($filters['open'])<input type="hidden" name="open" value="1">@endif
                <x-ui.icon name="map-pin"/>
                <label class="visually-hidden" for="delivery-district">{{ __('store::messages.delivery_place') }}</label>
                <select id="delivery-district" name="district" class="select" data-filter-auto>
                    <option value="0">{{ __('store::messages.choose_delivery_place') }}</option>
                    @foreach($districts as $city => $villages)
                        <optgroup label="{{ $city }}">
                            @foreach($villages as $id => $name)
                                <option value="{{ $id }}" @selected($filters['district'] === $id)>{{ $name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <noscript><button type="submit" class="button button--secondary">{{ __('site::messages.apply') }}</button></noscript>
            </form>
        </header>

        <nav class="scroller" aria-label="{{ __('site::messages.categories') }}">
            <a href="{{ $link(['open' => $filters['open'] ? null : 1]) }}" class="pill {{ $filters['open'] ? 'is-active' : '' }}">
                <x-ui.icon name="clock"/>{{ __('store::messages.open_now') }}
            </a>
            <a href="{{ $link(['category' => null]) }}" class="pill {{ $filters['category'] === null ? 'is-active' : '' }}">{{ __('site::messages.all') }}</a>
            @foreach($categories as $category)
                <a href="{{ $link(['category' => $category]) }}" class="pill {{ $filters['category'] === $category ? 'is-active' : '' }}">{{ __('store::messages.category_'.$category) }}</a>
            @endforeach
        </nav>

        @if($stores->isNotEmpty())
            <div class="grid grid--stores">
                @foreach($stores as $store)
                    @include('store::partials.card', ['store' => $store])
                @endforeach
            </div>
            {{ $stores->links('components.pagination') }}
        @else
            <x-ui.empty-state :icon="$type === 'market' ? 'basket' : 'utensils'" :title="__('store::messages.no_stores_'.$type)" :text="__('store::messages.no_stores_hint')"/>
        @endif

        <section class="promo-banner">
            <h2 class="promo-banner__title">{{ __('store::messages.join_title_'.$type) }}</h2>
            <p class="promo-banner__text">{{ __('store::messages.join_text') }}</p>
            <div class="row row--wrap">
                <a href="{{ route('business.register', ['type' => $type]) }}" class="button button--secondary">{{ __('store::messages.open_account_'.$type) }}</a>
            </div>
        </section>
    </div>
</div>
@endsection
