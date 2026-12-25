@extends('store::layouts.business', ['businessSection' => 'orders'])

@section('title', __('store::messages.orders').' · '.$store->getAttribute('name'))

@section('business_content')
<header class="panel-head">
    <div class="panel-head__text">
        <h1 class="title-page">{{ __('store::messages.orders') }}</h1>
        @if($store->isApproved())<p class="text-muted">{{ $store->availabilityLabel() }}</p>@endif
    </div>
    @include('store::business.partials.accepting')
</header>

<div class="stack stack--loose" data-live-region="{{ route('business.orders.index', $store) }}">
    @include('store::business.partials.board', ['store' => $store, 'orders' => $orders])
</div>
@endsection
