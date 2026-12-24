@extends('panel::layouts.panel', ['panelSection' => 'orders'])

@section('title', __('store::messages.order_number', ['code' => $order->getAttribute('code')]))

@section('panel_content')
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('panel.orders.index') }}">{{ __('store::messages.my_orders') }}</a>
    <span class="breadcrumb__separator">/</span>
    <span>{{ $order->getAttribute('code') }}</span>
</nav>

<div class="stack stack--loose" @if($order->isOpen()) data-live-region="{{ route('panel.orders.show', $order) }}" @endif>
    @include('store::orders.partials.status', ['order' => $order])
</div>
@endsection
