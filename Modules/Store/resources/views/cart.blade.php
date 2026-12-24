@extends('site::layouts.app')

@section('title', __('store::messages.cart'))

@section('content')
<div class="shell shell--narrow page">
    <div class="stack stack--loose">
        <h1 class="title-page">{{ __('store::messages.cart') }}</h1>

        @if($baskets->isNotEmpty())
            <div class="card">
                <div class="nav-list">
                    @foreach($baskets as $basket)
                        <a href="{{ route('stores.checkout', $basket->store) }}" class="nav-list__item">
                            <span>{{ $basket->store->getAttribute('name') }}</span>
                            <span class="row text-muted">
                                {{ trans_choice('store::messages.items', $basket->count(), ['count' => $basket->count()]) }} · {{ \Modules\Store\Support\Money::minorLabel($basket->total(), (string) $basket->store->getAttribute('currency')) }}
                                <x-ui.icon name="chevron-right"/>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @else
            <x-ui.empty-state icon="bag" :title="__('store::messages.cart_empty')" :text="__('store::messages.cart_empty_hint')">
                <div class="row row--wrap">
                    <a href="{{ route('stores.restaurants') }}" class="button button--secondary">{{ __('store::messages.title_restaurant') }}</a>
                    <a href="{{ route('stores.markets') }}" class="button button--secondary">{{ __('store::messages.title_market') }}</a>
                </div>
            </x-ui.empty-state>
        @endif
    </div>
</div>
@endsection
