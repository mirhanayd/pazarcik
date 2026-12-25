@php
    $today = $report->today();
    $waiting = (int) $store->getAttribute('waiting_orders_count');
    $ratings = (int) $store->getAttribute('rating_count');
@endphp
<a href="{{ route('business.orders.index', $store) }}" class="metric metric--card">
    <span class="metric__label">{{ __('store::messages.open_orders') }}</span>
    <span class="metric__value">{{ $store->getAttribute('open_orders_count') }}</span>
    <span class="metric__note {{ $waiting > 0 ? 'metric__note--waiting' : '' }}">{{ __('store::messages.waiting_count', ['count' => $waiting]) }}</span>
</a>
<div class="metric metric--card">
    <span class="metric__label">{{ __('store::messages.orders_today') }}</span>
    <span class="metric__value">{{ $today['orders'] }}</span>
    <span class="metric__note">{{ __('store::messages.delivered_count', ['count' => $today['delivered']]) }}</span>
</div>
<div class="metric metric--card">
    <span class="metric__label">{{ __('store::messages.revenue_today') }}</span>
    <span class="metric__value">{{ $report->money($today['revenue']) }}</span>
    <span class="metric__note">{{ __('store::messages.revenue_hint') }}</span>
</div>
<a href="{{ route('business.reviews', $store) }}" class="metric metric--card">
    <span class="metric__label">{{ __('store::messages.rating') }}</span>
    <span class="metric__value">{{ $ratings > 0 ? $store->ratingLabel() : '—' }}</span>
    <span class="metric__note">{{ trans_choice('store::messages.ratings_count', $ratings, ['count' => $ratings]) }}</span>
</a>
