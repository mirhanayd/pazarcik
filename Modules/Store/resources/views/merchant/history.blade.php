@extends('panel::layouts.panel', ['panelSection' => 'stores'])

@section('title', __('store::messages.history').' · '.$store->getAttribute('name'))

@php
    $tones = ['positive' => 'badge--positive', 'critical' => 'badge--critical', 'caution' => 'badge--caution', 'accent' => 'badge--accent'];
@endphp

@section('panel_content')
@include('store::merchant.partials.head', ['store' => $store, 'tab' => 'history'])

@if($orders->isNotEmpty())
    <section class="card">
        @foreach($orders as $order)
            <details class="history-row">
                <summary class="history-row__head">
                    <strong>{{ $order->getAttribute('code') }}</strong>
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
    <x-ui.empty-state icon="clock" :title="__('store::messages.no_history')"/>
@endif
@endsection
