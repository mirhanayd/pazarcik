@extends('store::layouts.business', ['businessSection' => 'history'])

@section('title', __('store::messages.history').' · '.$store->getAttribute('name'))

@php
    $tones = ['positive' => 'badge--positive', 'critical' => 'badge--critical', 'caution' => 'badge--caution', 'accent' => 'badge--accent'];
@endphp

@section('business_content')
<header class="panel-head">
    <h1 class="title-page">{{ __('store::messages.history') }}</h1>
    <form method="GET" action="{{ route('business.orders.history', $store) }}" class="input-group" role="search">
        <span class="input-affix">
            <x-ui.icon name="search" class="input-affix__icon"/>
            <label class="visually-hidden" for="order-search">{{ __('store::messages.search_orders') }}</label>
            <input id="order-search" type="search" name="q" value="{{ $term }}" class="input" maxlength="80" placeholder="{{ __('store::messages.search_orders') }}">
        </span>
        <button type="submit" class="button button--secondary">{{ __('site::messages.search') }}</button>
    </form>
</header>

@if($orders->isNotEmpty())
    <section class="card">
        @foreach($orders as $order)
            <details class="history-row" @if($term !== '' && $orders->count() === 1) open @endif>
                <summary class="history-row__head">
                    <strong>{{ $order->getAttribute('code') }}</strong>
                    <span>{{ $order->getAttribute('customer_name') }}</span>
                    <span class="badge {{ $tones[$order->statusTone()] }}">{{ $order->statusLabel() }}</span>
                    @if($order->getAttribute('rating') !== null)
                        <x-ui.rating :average="$order->getAttribute('rating')" :total="1" :show-count="false"/>
                    @endif
                    <span class="spacer"></span>
                    <span class="text-meta">{{ $order->getAttribute('created_at')->isoFormat('D MMM HH:mm') }}</span>
                    <span>{{ $order->money('total') }}</span>
                </summary>
                @include('store::partials.order-items', ['order' => $order])
                <div class="card__body">
                    <p class="text-body">
                        {{ $order->getAttribute('customer_name') }} · {{ $order->getAttribute('customer_phone') }}<br>
                        {{ $order->getAttribute('address') }}, {{ $order->placeLabel() }}
                    </p>
                    @if($order->isCancelled())<p class="text-muted">{{ $order->cancellationLabel(auth()->id()) }}</p>@endif
                    @if(filled($order->getAttribute('review')))<p class="text-body">{{ $order->getAttribute('review') }}</p>@endif
                </div>
            </details>
        @endforeach
    </section>

    {{ $orders->links('components.pagination') }}
@else
    <x-ui.empty-state icon="clock" :title="$term === '' ? __('store::messages.no_history') : __('store::messages.no_orders_found')"/>
@endif
@endsection
