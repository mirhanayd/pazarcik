@extends('store::layouts.business')

@section('title', __('store::messages.control_panel'))

@php
    $tones = ['draft' => 'badge--accent', 'approved' => 'badge--positive', 'pending' => 'badge--caution', 'suspended' => 'badge--critical'];
@endphp

@section('business_content')
<header class="panel-head">
    <h1 class="title-page">{{ __('store::messages.my_stores') }}</h1>
    <div class="row row--wrap">
        @foreach(\Modules\Store\Models\Store::types() as $type)
            <a href="{{ route('business.register', ['type' => $type]) }}" class="button button--secondary button--small"><x-ui.icon name="plus"/>{{ __('store::messages.add_'.$type) }}</a>
        @endforeach
    </div>
</header>

<section class="card">
    <div class="data-list">
        @foreach($stores as $business)
            @php
                $cover = $business->coverUrl();
                $waiting = (int) $business->getAttribute('waiting_orders_count');
                $open = (int) $business->getAttribute('open_orders_count');
            @endphp
            <article class="data-row">
                <div class="data-row__media">
                    @if($cover)
                        <img src="{{ $cover }}" alt="" loading="lazy">
                    @else
                        <span class="listing-card__placeholder"><x-ui.icon :name="$business->isMarket() ? 'basket' : 'utensils'"/></span>
                    @endif
                </div>
                <div class="data-row__main">
                    <p class="data-row__title"><a href="{{ route('business.show', $business) }}">{{ $business->getAttribute('name') }}</a></p>
                    <div class="data-row__meta">
                        <span class="badge {{ $tones[$business->getAttribute('status')] }}">{{ __('store::messages.store_status_'.$business->getAttribute('status')) }}</span>
                        <span>{{ __('store::messages.type_'.$business->getAttribute('type')) }}</span>
                        <span>{{ trans_choice('store::messages.open_orders_count', $open, ['count' => $open]) }}</span>
                        @if($waiting > 0)<span class="metric__note--waiting">{{ __('store::messages.waiting_count', ['count' => $waiting]) }}</span>@endif
                    </div>
                </div>
                <div class="data-row__actions">
                    <a href="{{ route('business.show', $business) }}" class="button button--primary button--small">{{ __('store::messages.control_panel') }}</a>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endsection
