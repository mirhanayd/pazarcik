@extends('store::layouts.business', ['businessSection' => 'reviews'])

@section('title', __('store::messages.reviews').' · '.$store->getAttribute('name'))

@section('business_content')
<header class="panel-head">
    <div class="panel-head__text">
        <h1 class="title-page">{{ __('store::messages.reviews') }}</h1>
        @if($orders->isNotEmpty())
            <p class="text-muted">{{ $store->ratingLabel() }} · {{ trans_choice('store::messages.ratings_count', (int) $store->getAttribute('rating_count'), ['count' => $store->getAttribute('rating_count')]) }}</p>
        @endif
    </div>
</header>

@if($orders->isNotEmpty())
    <section class="card">
        <div class="card__body">
            @foreach($orders as $order)
                @include('store::business.partials.review', ['order' => $order])
            @endforeach
        </div>
    </section>

    {{ $orders->links('components.pagination') }}
@else
    <x-ui.empty-state icon="star" :title="__('store::messages.no_reviews')" :text="__('store::messages.no_reviews_hint')"/>
@endif
@endsection
