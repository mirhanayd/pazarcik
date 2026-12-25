@php
    $settings = $generalSettings ?? [];
    $siteName = $settings['site_name'] ?? config('app.name', 'OpenClassify');
    $siteDescription = $settings['site_description'] ?? __('site::messages.tagline');
    $siteLogoUrl = $settings['site_logo_url'] ?? null;
    $isAuthenticated = auth()->check();
    $account = is_array($headerAccountMeta ?? null) ? $headerAccountMeta : [];
    $messageCount = max(0, (int) ($account['messages'] ?? 0));
    $notificationCount = max(0, (int) ($account['notifications'] ?? 0));
    $favoriteCount = max(0, (int) ($account['favorites'] ?? 0));
    $ownsBusiness = (bool) ($account['owns_business'] ?? false);
    $badge = static fn (int $count): string => $count > 99 ? '99+' : (string) $count;
    $navCategories = collect($headerNavCategories ?? [])->values();
    $cities = collect($headerCities ?? []);
    $activeCity = $cities->firstWhere('id', request()->integer('city'));
    $browseQuery = request()->routeIs('listings.index')
        ? request()->except(['country', 'city', 'district', 'page'])
        : [];
    $locales = config('app.available_locales', ['en']);
    $localeNames = [
        'en' => 'English', 'tr' => 'Türkçe', 'ar' => 'العربية', 'zh' => '中文',
        'es' => 'Español', 'fr' => 'Français', 'de' => 'Deutsch', 'pt' => 'Português',
        'ru' => 'Русский', 'ja' => '日本語',
    ];
    $chromeless = trim((string) $__env->yieldContent('chromeless')) === '1';
    $sellRoute = $isAuthenticated ? route('panel.listings.create') : route('login');
    $activeService = trim((string) $__env->yieldContent('service'))
        ?: (request()->routeIs('home', 'listings.*', 'categories.*', 'sellers.*', 'favorites.*', 'promotions.*') ? 'listing' : '');
    $isDelivery = in_array($activeService, ['restaurant', 'market'], true);
    $services = [
        'listing' => ['label' => __('site::messages.marketplace'), 'icon' => 'tag', 'url' => route('home')],
        'restaurant' => ['label' => __('store::messages.title_restaurant'), 'icon' => 'utensils', 'url' => route('stores.restaurants')],
        'market' => ['label' => __('store::messages.title_market'), 'icon' => 'basket', 'url' => route('stores.markets')],
    ];
    $searchField = $isDelivery ? 'q' : 'search';
    $searchPlaceholder = $isDelivery ? __('store::messages.search_'.$activeService) : __('site::messages.search_placeholder');
    $cartCount = max(0, (int) ($cartCount ?? 0));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#000000" media="(prefers-color-scheme: dark)">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/pwa/icon-192.png">
    <link rel="apple-touch-icon" href="/pwa/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $siteName }}">
    <title>@hasSection('title')@yield('title') — {{ $siteName }}@else{{ $siteName }}@endif</title>
    <meta name="description" content="@hasSection('description')@yield('description')@else{{ $siteDescription }}@endif">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="@hasSection('title')@yield('title')@else{{ $siteName }}@endif">
    <meta property="og:description" content="@hasSection('description')@yield('description')@else{{ $siteDescription }}@endif">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
    @vite(['resources/ts/app.ts'])
    @livewireStyles
</head>
<body
    @foreach(($realtime ?? null) ?: [] as $name => $value) data-realtime-{{ $name }}="{{ $value }}" @endforeach
>

@yield('topbar')

@unless($chromeless)
<header class="site-header" data-sticky-header>
    <div class="shell shell--wide">
        <div class="site-header__bar">
            <div class="row">
                <button
                    type="button"
                    class="icon-button site-header__menu-trigger"
                    data-nav-drawer-open
                    aria-controls="site-navigation"
                    aria-expanded="false"
                    aria-label="{{ __('site::messages.menu') }}"
                ><x-ui.icon name="menu"/></button>

                <a href="{{ route('home') }}" class="brand">
                    <span class="brand__mark">
                        @if($siteLogoUrl)
                            <img src="{{ $siteLogoUrl }}" alt="">
                        @else
                            {{ mb_substr($siteName, 0, 1) }}
                        @endif
                    </span>
                    <span class="brand__name">{{ $siteName }}</span>
                </a>
            </div>

            <nav class="service-switch {{ request()->routeIs('home', 'listings.index', 'categories.index', 'stores.restaurants', 'stores.markets') ? 'service-switch--top' : '' }}" aria-label="{{ $siteName }}">
                @foreach($services as $key => $service)
                    <a href="{{ $service['url'] }}" class="service-switch__item {{ $activeService === $key ? 'is-active' : '' }}" @if($activeService === $key) aria-current="true" @endif>
                        <x-ui.icon :name="$service['icon']"/>
                        <span>{{ $service['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form action="{{ $isDelivery ? $services[$activeService]['url'] : route('listings.index') }}" method="GET" class="site-search" role="search" data-search-form>
                <x-ui.icon name="search" class="site-search__icon"/>
                <label class="visually-hidden" for="site-search-input">{{ __('site::messages.search') }}</label>
                <input
                    id="site-search-input"
                    type="search"
                    name="{{ $searchField }}"
                    value="{{ request($searchField) }}"
                    placeholder="{{ $searchPlaceholder }}"
                    class="site-search__input"
                    data-search-input
                    autocomplete="off"
                >
                <button type="button" class="site-search__clear" data-search-clear hidden aria-label="{{ __('site::messages.clear') }}">
                    <x-ui.icon name="close"/>
                </button>
                <button type="submit" class="site-search__submit">{{ __('site::messages.search') }}</button>
            </form>

            <div class="site-header__actions" data-disclosure-group>
                @unless($isDelivery)
                <details class="menu site-header__desktop-only site-header__wide-only" data-disclosure>
                    <summary class="location-trigger">
                        <x-ui.icon name="map-pin"/>
                        <span>{{ $activeCity['name'] ?? __('site::messages.all_locations') }}</span>
                        <x-ui.icon name="chevron-down"/>
                    </summary>
                    <div class="menu__panel">
                        <a href="{{ route('listings.index', $browseQuery) }}" class="menu__item">{{ __('site::messages.all_locations') }}</a>
                        @foreach($cities as $city)
                            <a href="{{ route('listings.index', [...$browseQuery, 'city' => $city['id']]) }}" class="menu__item">
                                <span>{{ $city['name'] }}</span>
                                @if($activeCity === $city)<x-ui.icon name="check"/>@endif
                            </a>
                        @endforeach
                    </div>
                </details>
                @endunless

                @if($isDelivery || $cartCount > 0)
                    <a href="{{ route('cart.index') }}" class="icon-button" aria-label="{{ __('store::messages.cart') }}">
                        <x-ui.icon name="bag"/>
                        <span class="icon-button__badge {{ $cartCount > 0 ? '' : 'is-hidden' }}" data-cart-badge>{{ $badge($cartCount) }}</span>
                    </a>
                @endif

                @auth
                    <a href="{{ route('favorites.index') }}" class="icon-button site-header__desktop-only" aria-label="{{ __('site::messages.favorites') }}">
                        <x-ui.icon name="heart"/>
                        @if($favoriteCount > 0)<span class="icon-button__badge">{{ $badge($favoriteCount) }}</span>@endif
                    </a>
                    <a href="{{ route('panel.notifications.index') }}" class="icon-button site-header__desktop-only" aria-label="{{ __('notification::messages.notifications') }}">
                        <x-ui.icon name="bell"/>
                        @if($notificationCount > 0)<span class="icon-button__badge">{{ $badge($notificationCount) }}</span>@endif
                    </a>
                    <a href="{{ route('panel.inbox.index') }}" class="icon-button {{ $isDelivery ? 'site-header__desktop-only' : '' }}" aria-label="{{ __('site::messages.inbox') }}">
                        <x-ui.icon name="mail"/>
                        <span class="icon-button__badge {{ $messageCount > 0 ? '' : 'is-hidden' }}" data-inbox-badge="{{ $messageCount }}">{{ $badge($messageCount) }}</span>
                    </a>

                    <details class="menu site-header__desktop-only" data-disclosure>
                        <summary class="icon-button" aria-label="{{ __('site::messages.account') }}"><x-ui.icon name="user"/></summary>
                        <div class="menu__panel">
                            <p class="menu__label">{{ auth()->user()->getDisplayName() }}</p>
                            @if($ownsBusiness)
                                <a href="{{ route('business.index') }}" class="menu__item">{{ __('store::messages.control_panel') }}</a>
                                <div class="menu__separator"></div>
                            @endif
                            <a href="{{ route('panel.index') }}" class="menu__item">{{ __('site::messages.dashboard') }}</a>
                            <a href="{{ route('panel.listings.index') }}" class="menu__item">{{ __('site::messages.my_listings') }}</a>
                            <a href="{{ route('panel.offers.index') }}" class="menu__item">{{ __('offer::messages.offers') }}</a>
                            <a href="{{ route('panel.orders.index') }}" class="menu__item">{{ __('store::messages.my_orders') }}</a>
                            <a href="{{ route('panel.promotions.index') }}" class="menu__item">{{ __('promotion::messages.promotions') }}</a>
                            <a href="{{ route('panel.profile.edit') }}" class="menu__item">{{ __('site::messages.my_profile') }}</a>
                            <div class="menu__separator"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="menu__item">{{ __('site::messages.logout') }}</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="button button--ghost button--small site-header__desktop-only">
                        {{ __('site::messages.login') }}
                    </a>
                @endauth

                @unless($isDelivery)
                    <a href="{{ $sellRoute }}" class="button button--primary button--small">
                        <x-ui.icon name="plus"/>
                        <span>{{ __('site::messages.sell') }}</span>
                    </a>
                @endunless
            </div>
        </div>
    </div>

    @unless($isDelivery)
    <nav class="category-bar" aria-label="{{ __('site::messages.categories') }}">
        <div class="shell shell--wide">
            <div class="category-bar__track">
                <a href="{{ route('categories.index') }}" class="category-bar__link">
                    <x-ui.icon name="grid"/>
                    <span>{{ __('site::messages.all_categories') }}</span>
                </a>
                @foreach($navCategories as $navCategory)
                    <a
                        href="{{ route('listings.index', ['category' => $navCategory['id']]) }}"
                        class="category-bar__link {{ (int) request('category') === (int) $navCategory['id'] ? 'is-active' : '' }}"
                    >{{ $navCategory['name'] }}</a>
                @endforeach
            </div>
        </div>
    </nav>
    @endunless
</header>

<div class="drawer" id="site-navigation" data-nav-drawer aria-hidden="true">
    <button type="button" class="drawer__scrim" data-nav-drawer-close aria-label="{{ __('site::messages.close') }}"></button>
    <div class="drawer__panel" role="dialog" aria-modal="true" aria-label="{{ __('site::messages.menu') }}">
        <div class="drawer__head">
            <span class="drawer__title">{{ __('site::messages.menu') }}</span>
            <button type="button" class="icon-button" data-nav-drawer-close aria-label="{{ __('site::messages.close') }}">
                <x-ui.icon name="close"/>
            </button>
        </div>
        <div class="drawer__body">
            <div class="stack stack--tight">
                <a href="{{ $sellRoute }}" class="button button--primary button--block">{{ __('site::messages.sell') }}</a>
                <a href="{{ route('listings.index') }}" class="button button--secondary button--block">{{ __('site::messages.browse') }}</a>
            </div>

            <div class="stack stack--tight">
                <p class="text-eyebrow">{{ __('site::messages.browse') }}</p>
                <div class="nav-list">
                    <a href="{{ route('home') }}" class="nav-list__item"><span>{{ __('site::messages.home') }}</span><x-ui.icon name="chevron-right"/></a>
                    <a href="{{ route('listings.index') }}" class="nav-list__item"><span>{{ __('site::messages.all_listings') }}</span><x-ui.icon name="chevron-right"/></a>
                    <a href="{{ route('categories.index') }}" class="nav-list__item"><span>{{ __('site::messages.categories') }}</span><x-ui.icon name="chevron-right"/></a>
                    <a href="{{ route('stores.restaurants') }}" class="nav-list__item"><span>{{ __('store::messages.title_restaurant') }}</span><x-ui.icon name="chevron-right"/></a>
                    <a href="{{ route('stores.markets') }}" class="nav-list__item"><span>{{ __('store::messages.title_market') }}</span><x-ui.icon name="chevron-right"/></a>
                    <a href="{{ route('promotions.plans') }}" class="nav-list__item"><span>{{ __('promotion::messages.plans') }}</span><x-ui.icon name="chevron-right"/></a>
                </div>
            </div>

            <div class="stack stack--tight">
                <p class="text-eyebrow">{{ __('site::messages.account') }}</p>
                <div class="nav-list">
                    @auth
                        @if($ownsBusiness)
                            <a href="{{ route('business.index') }}" class="nav-list__item"><span>{{ __('store::messages.control_panel') }}</span><x-ui.icon name="chevron-right"/></a>
                        @endif
                        <a href="{{ route('panel.index') }}" class="nav-list__item"><span>{{ __('site::messages.dashboard') }}</span><x-ui.icon name="chevron-right"/></a>
                        <a href="{{ route('panel.listings.index') }}" class="nav-list__item"><span>{{ __('site::messages.my_listings') }}</span><x-ui.icon name="chevron-right"/></a>
                        <a href="{{ route('panel.offers.index') }}" class="nav-list__item"><span>{{ __('offer::messages.offers') }}</span><x-ui.icon name="chevron-right"/></a>
                        <a href="{{ route('panel.orders.index') }}" class="nav-list__item"><span>{{ __('store::messages.my_orders') }}</span><x-ui.icon name="chevron-right"/></a>
                        <a href="{{ route('favorites.index') }}" class="nav-list__item"><span>{{ __('site::messages.favorites') }}</span><x-ui.icon name="chevron-right"/></a>
                        <a href="{{ route('panel.notifications.index') }}" class="nav-list__item"><span>{{ __('notification::messages.notifications') }}</span><x-ui.icon name="chevron-right"/></a>
                        <a href="{{ route('panel.profile.edit') }}" class="nav-list__item"><span>{{ __('site::messages.my_profile') }}</span><x-ui.icon name="chevron-right"/></a>
                    @else
                        <a href="{{ route('login') }}" class="nav-list__item"><span>{{ __('site::messages.login') }}</span><x-ui.icon name="chevron-right"/></a>
                        <a href="{{ route('register') }}" class="nav-list__item"><span>{{ __('site::messages.register') }}</span><x-ui.icon name="chevron-right"/></a>
                    @endauth
                </div>
            </div>

            <div class="stack stack--tight">
                <p class="text-eyebrow">{{ __('site::messages.language') }}</p>
                <div class="chip-row">
                    @foreach($locales as $locale)
                        <a href="{{ route('lang.switch', $locale) }}" class="pill {{ app()->getLocale() === $locale ? 'is-active' : '' }}">
                            {{ $localeNames[$locale] ?? strtoupper($locale) }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        @auth
            <div class="drawer__foot">
                <form method="POST" action="{{ route('logout') }}" class="row" style="width:100%">
                    @csrf
                    <button type="submit" class="button button--secondary button--block">{{ __('site::messages.logout') }}</button>
                </form>
            </div>
        @endauth
    </div>
</div>
@endunless

<main>
    @if(! $chromeless && (session('success') || session('error') || $errors->any()))
        <div class="shell shell--wide" style="padding-top: var(--space-4)">
            <x-ui.flash/>
        </div>
    @endif

    @yield('content')
</main>

@unless($chromeless)
<footer class="site-footer">
    <div class="shell shell--wide">
        <div class="site-footer__grid">
            <div class="site-footer__column">
                <a href="{{ route('home') }}" class="brand">
                    <span class="brand__mark">
                        @if($siteLogoUrl)<img src="{{ $siteLogoUrl }}" alt="">@else{{ mb_substr($siteName, 0, 1) }}@endif
                    </span>
                    <span class="brand__name">{{ $siteName }}</span>
                </a>
                <p class="text-muted" style="max-width: 44ch">{{ $siteDescription }}</p>
            </div>

            <div class="site-footer__column">
                <p class="site-footer__heading">{{ __('site::messages.browse') }}</p>
                <a href="{{ route('listings.index') }}" class="site-footer__link">{{ __('site::messages.all_listings') }}</a>
                <a href="{{ route('categories.index') }}" class="site-footer__link">{{ __('site::messages.categories') }}</a>
                <a href="{{ route('stores.restaurants') }}" class="site-footer__link">{{ __('store::messages.title_restaurant') }}</a>
                <a href="{{ route('stores.markets') }}" class="site-footer__link">{{ __('store::messages.title_market') }}</a>
                <a href="{{ route('promotions.plans') }}" class="site-footer__link">{{ __('promotion::messages.plans') }}</a>
                @foreach($helpPages as $helpPage)
                    <a href="{{ route('pages.show', $helpPage->getAttribute('slug')) }}" class="site-footer__link">{{ $helpPage->getAttribute('title') }}</a>
                @endforeach
            </div>

            <div class="site-footer__column">
                <p class="site-footer__heading">{{ __('site::messages.company') }}</p>
                @foreach($footerPages as $footerPage)
                    <a href="{{ route('pages.show', $footerPage->getAttribute('slug')) }}" class="site-footer__link">{{ $footerPage->getAttribute('title') }}</a>
                @endforeach
                @foreach($legalPages as $legalPage)
                    <a href="{{ route('pages.show', $legalPage->getAttribute('slug')) }}" class="site-footer__link">{{ $legalPage->getAttribute('title') }}</a>
                @endforeach
            </div>

            <div class="site-footer__column">
                <p class="site-footer__heading">{{ __('site::messages.account') }}</p>
                @auth
                    <a href="{{ route('panel.index') }}" class="site-footer__link">{{ __('site::messages.dashboard') }}</a>
                    <a href="{{ route('panel.listings.create') }}" class="site-footer__link">{{ __('site::messages.sell') }}</a>
                @else
                    <a href="{{ route('login') }}" class="site-footer__link">{{ __('site::messages.login') }}</a>
                    <a href="{{ route('register') }}" class="site-footer__link">{{ __('site::messages.register') }}</a>
                @endauth
                <a href="{{ route('business.index') }}" class="site-footer__link">{{ $ownsBusiness ? __('store::messages.control_panel') : __('store::messages.business_account') }}</a>
            </div>
        </div>

        <div class="site-footer__bottom">
            <p>© {{ date('Y') }} {{ $siteName }}</p>
            <div class="locale-list">
                @foreach($locales as $locale)
                    <a href="{{ route('lang.switch', $locale) }}" class="locale-list__item {{ app()->getLocale() === $locale ? 'is-active' : '' }}">{{ $locale }}</a>
                @endforeach
            </div>
        </div>
    </div>
</footer>
@endunless

@livewireScripts
<x-impersonate::banner/>
</body>
</html>
