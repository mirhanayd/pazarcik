@extends('site::layouts.app')

@section('chromeless', '1')

@php
    $store ??= null;
    $businessSection ??= '';
    $navigation = $store ? \Modules\Store\Support\BusinessNavigation::for($store, $businessSection) : null;
    $siteName = $generalSettings['site_name'] ?? config('app.name');
@endphp

@section('topbar')
<header class="site-header" data-sticky-header>
    <div class="shell shell--wide">
        <div class="business-bar" data-disclosure-group>
            <a href="{{ $store ? route('business.show', $store) : route('business.index') }}" class="brand" aria-label="{{ __('store::messages.control_panel') }}">
                <span class="brand__mark">{{ mb_substr($siteName, 0, 1) }}</span>
                <span class="brand__name">{{ __('store::messages.control_panel') }}</span>
            </a>

            @if($navigation)
                <details class="menu business-bar__switch" data-disclosure>
                    <summary class="location-trigger">
                        <x-ui.icon :name="$store->isMarket() ? 'basket' : 'utensils'"/>
                        <span>{{ $store->getAttribute('name') }}</span>
                        <x-ui.icon name="chevron-down"/>
                    </summary>
                    <div class="menu__panel menu__panel--start">
                        @foreach($navigation->stores as $option)
                            <a href="{{ route('business.show', $option) }}" class="menu__item">
                                <span>{{ $option->getAttribute('name') }}</span>
                                @if($option->is($store))<x-ui.icon name="check"/>@endif
                            </a>
                        @endforeach
                        <div class="menu__separator"></div>
                        @foreach(\Modules\Store\Models\Store::types() as $option)
                            <a href="{{ route('business.register', ['type' => $option]) }}" class="menu__item">{{ __('store::messages.add_'.$option) }}</a>
                        @endforeach
                    </div>
                </details>
            @endif

            <span class="spacer"></span>

            @if($navigation)
                <button type="button" class="button button--ghost button--small business-bar__sound" data-order-sound aria-pressed="false" aria-label="{{ __('store::messages.order_sound') }}">
                    <x-ui.icon name="bell"/>
                    <span>{{ __('store::messages.order_sound') }}</span>
                </button>
            @endif

            <details class="menu" data-disclosure>
                <summary class="icon-button" aria-label="{{ __('site::messages.account') }}"><x-ui.icon name="user"/></summary>
                <div class="menu__panel">
                    <p class="menu__label">{{ auth()->user()->getDisplayName() }}</p>
                    <a href="{{ route('home') }}" class="menu__item">{{ __('store::messages.back_to_site') }}</a>
                    <a href="{{ route('panel.profile.edit') }}" class="menu__item">{{ __('site::messages.my_profile') }}</a>
                    @foreach(array_diff(config('app.available_locales'), [app()->getLocale()]) as $locale)
                        <a href="{{ route('lang.switch', $locale) }}" class="menu__item">{{ __('store::messages.locale_'.$locale) }}</a>
                    @endforeach
                    <div class="menu__separator"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="menu__item">{{ __('site::messages.logout') }}</button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>
@endsection

@section('content')
<div class="shell shell--wide">
    @if($navigation)
        <div class="panel-layout">
            <nav
                class="panel-nav"
                aria-label="{{ __('store::messages.control_panel') }}"
                data-live-region="{{ route('business.navigation', ['store' => $store, 'section' => $businessSection]) }}"
                data-order-alert="{{ $navigation->waiting() }}"
            >
                @include('store::business.partials.navigation', ['navigation' => $navigation])
            </nav>

            <div class="stack stack--loose">
                <x-ui.flash/>
                @if($store->isDraft() && $businessSection !== 'overview')
                    <a href="{{ route('business.show', $store) }}" class="alert alert--caution">
                        <x-ui.icon name="clock"/>
                        <span>{{ __('store::messages.setup_continue') }}</span>
                    </a>
                @endif
                @yield('business_content')
            </div>
        </div>
    @else
        <div class="page stack stack--loose">
            <x-ui.flash/>
            @yield('business_content')
        </div>
    @endif
</div>
@endsection
