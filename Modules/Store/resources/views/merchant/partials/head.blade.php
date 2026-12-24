@php
    $accepting = (bool) $store->getAttribute('is_accepting_orders');
    $status = (string) $store->getAttribute('status');
    $tabs = [
        'orders' => [__('store::messages.orders'), route('panel.stores.orders.index', $store)],
        'products' => [__('store::messages.products_'.$store->getAttribute('type')), route('panel.stores.products.index', $store)],
        'history' => [__('store::messages.history'), route('panel.stores.orders.history', $store)],
        'settings' => [__('store::messages.settings'), route('panel.stores.edit', $store)],
    ];
@endphp

<header class="panel-head">
    <div class="panel-head__text">
        <h1 class="title-page">{{ $store->getAttribute('name') }}</h1>
        <p class="text-muted">
            {{ $store->isApproved() ? $store->availabilityLabel() : __('store::messages.store_status_'.$status) }}
            @if($store->isApproved())
                · <a href="{{ route('stores.show', $store) }}" class="text-link">{{ __('store::messages.view_page') }}</a>
            @endif
        </p>
    </div>

    @if($store->isApproved())
        <form method="POST" action="{{ route('panel.stores.accepting', $store) }}">
            @csrf
            <input type="hidden" name="accepting" value="{{ $accepting ? 0 : 1 }}">
            <button type="submit" class="button {{ $accepting ? 'button--secondary' : 'button--primary' }}">{{ $accepting ? __('store::messages.pause_orders') : __('store::messages.resume_orders') }}</button>
        </form>
    @endif
</header>

@unless($store->isApproved())
    <div class="alert alert--caution" role="status">
        <x-ui.icon name="clock"/>
        <span>{{ __('store::messages.store_status_'.$status.'_hint') }}</span>
    </div>
@endunless

<nav class="chip-row" aria-label="{{ $store->getAttribute('name') }}">
    @foreach($tabs as $key => [$label, $url])
        <a href="{{ $url }}" class="pill {{ $tab === $key ? 'is-active' : '' }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
