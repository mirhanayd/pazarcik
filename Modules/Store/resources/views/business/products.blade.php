@extends('store::layouts.business', ['businessSection' => 'products'])

@section('title', __('store::messages.products_'.$store->getAttribute('type')).' · '.$store->getAttribute('name'))

@php
    $productCount = $menu->sum(static fn (array $group): int => $group['products']->count());
@endphp

@section('business_content')
<header class="panel-head">
    <h1 class="title-page">{{ __('store::messages.products_'.$store->getAttribute('type')) }}</h1>
    <a href="{{ route('business.products.create', $store) }}" class="button button--primary"><x-ui.icon name="plus"/>{{ __('store::messages.new_product') }}</a>
</header>

<div class="row row--between row--wrap">
    @if($productCount > 5)
        <span class="input-affix">
            <x-ui.icon name="search" class="input-affix__icon"/>
            <label class="visually-hidden" for="product-filter">{{ __('store::messages.search_in_store') }}</label>
            <input id="product-filter" type="search" class="input" placeholder="{{ __('store::messages.search_in_store') }}" autocomplete="off" data-product-filter>
        </span>
    @endif
    <form method="POST" action="{{ route('business.sections.store', $store) }}" class="input-group">
        @csrf
        <label class="visually-hidden" for="new-section">{{ __('store::messages.new_section') }}</label>
        <input id="new-section" type="text" name="name" class="input" maxlength="80" placeholder="{{ __('store::messages.new_section') }}" required>
        <button type="submit" class="button button--secondary">{{ __('store::messages.add') }}</button>
    </form>
</div>

@foreach($menu as $group)
    @continue($group['section'] === null && $group['products']->isEmpty())
    <section class="card" data-product-section>
        <div class="card__head">
            <h2 class="card__title">{{ $group['name'] }}</h2>
            @if($group['section'])
                <div class="row">
                    @unless($loop->first)
                        <form method="POST" action="{{ route('business.sections.up', [$store, $group['section']]) }}">
                            @csrf
                            <button type="submit" class="icon-button" aria-label="{{ __('store::messages.move_up') }}"><x-ui.icon name="arrow-up"/></button>
                        </form>
                    @endunless
                    <button type="button" class="icon-button" data-dialog-open="section-{{ $group['id'] }}" aria-label="{{ __('store::messages.edit') }}"><x-ui.icon name="edit"/></button>
                    <a href="{{ route('business.products.create', ['store' => $store, 'section' => $group['id']]) }}" class="icon-button" aria-label="{{ __('store::messages.new_product') }}"><x-ui.icon name="plus"/></a>
                </div>
            @endif
        </div>

        @if($group['section'])
            <dialog id="section-{{ $group['id'] }}" class="sheet" aria-label="{{ $group['name'] }}">
                <div class="card__head">
                    <h3 class="card__title">{{ $group['name'] }}</h3>
                    <button type="button" class="icon-button" data-dialog-close aria-label="{{ __('site::messages.close') }}"><x-ui.icon name="close"/></button>
                </div>
                <div class="sheet__body">
                    <form method="POST" action="{{ route('business.sections.update', [$store, $group['section']]) }}" class="input-group">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $group['name'] }}" class="input" maxlength="80" aria-label="{{ __('store::messages.section_name') }}" required>
                        <button type="submit" class="button button--primary">{{ __('store::messages.save') }}</button>
                    </form>
                    <form method="POST" action="{{ route('business.sections.destroy', [$store, $group['section']]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button--critical">{{ __('store::messages.remove_section') }}</button>
                        <p class="field__hint">{{ __('store::messages.remove_section_hint') }}</p>
                    </form>
                </div>
            </dialog>
        @endif

        @forelse($group['products'] as $product)
            @php($photo = $product->photoUrl())
            @php($available = (bool) $product->getAttribute('is_available'))
            <article class="product-row product-row--managed {{ $product->isOrderable() ? '' : 'is-unavailable' }}" data-product-name="{{ $product->getAttribute('name') }}">
                @if($photo)<img src="{{ $photo }}" alt="" class="product-row__photo" width="480" height="480" loading="lazy">@endif
                <div class="product-row__main">
                    <h3 class="product-row__name"><a href="{{ route('business.products.edit', [$store, $product]) }}">{{ $product->getAttribute('name') }}</a></h3>
                    <p class="product-row__price">
                        {{ $product->priceLabel() }}
                        @if(filled($product->getAttribute('unit')))<span class="text-meta">/ {{ $product->getAttribute('unit') }}</span>@endif
                    </p>
                </div>
                @if($store->isMarket())
                    <form method="POST" action="{{ route('business.products.stock', [$store, $product]) }}" class="stock-form">
                        @csrf
                        <label class="text-meta" for="stock-{{ $product->getKey() }}">{{ __('store::messages.stock') }}</label>
                        <input id="stock-{{ $product->getKey() }}" type="number" name="stock" min="0" step="1" inputmode="numeric" value="{{ $product->getAttribute('stock') }}" class="input" placeholder="∞">
                        <button type="submit" class="icon-button" aria-label="{{ __('store::messages.update_stock') }}"><x-ui.icon name="check"/></button>
                    </form>
                @endif
                <form method="POST" action="{{ route('business.products.availability', [$store, $product]) }}">
                    @csrf
                    <input type="hidden" name="available" value="{{ $available ? 0 : 1 }}">
                    <button type="submit" class="button button--small {{ $available ? 'button--secondary' : 'button--primary' }}">{{ $available ? __('store::messages.mark_sold_out') : __('store::messages.mark_available') }}</button>
                </form>
            </article>
        @empty
            <div class="card__body"><p class="text-muted">{{ __('store::messages.empty_section') }}</p></div>
        @endforelse
    </section>
@endforeach

@if($productCount === 0 && $menu->count() === 1)
    <x-ui.empty-state :icon="$store->isMarket() ? 'basket' : 'utensils'" :title="__('store::messages.no_products')" :text="__('store::messages.no_products_hint')"/>
@endif
@endsection
