@extends('panel::layouts.panel', ['panelSection' => 'stores'])

@section('title', __('store::messages.orders').' · '.$store->getAttribute('name'))

@section('panel_content')
@include('store::merchant.partials.head', ['store' => $store, 'tab' => 'orders'])

<div class="row row--end">
    <button type="button" class="button button--ghost button--small" data-order-sound aria-pressed="false">
        <x-ui.icon name="bell"/>
        <span>{{ __('store::messages.order_sound') }}</span>
    </button>
</div>

<div
    class="stack stack--loose"
    data-live-region="{{ route('panel.stores.orders.index', $store) }}"
    data-live-always
    data-order-board="{{ $orders->filter(fn ($order): bool => $order->isPending())->count() }}"
>
    @include('store::merchant.partials.board', ['store' => $store, 'orders' => $orders])
</div>
@endsection
