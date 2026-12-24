@extends('panel::layouts.panel', ['panelSection' => 'stores'])

@php
    $action = $product->exists ? route('panel.stores.products.update', [$store, $product]) : route('panel.stores.products.store', $store);
    $groups = is_array(old('options')) ? array_values(old('options')) : array_map(
        static fn (array $group): array => [...$group, 'required' => $group['min'] > 0],
        $product->optionGroups()->toArray(),
    );
    $photo = $product->exists ? $product->photoUrl() : null;
    $isAvailable = old('name') !== null ? (bool) old('is_available') : (bool) $product->getAttribute('is_available');
@endphp

@section('title', $product->exists ? $product->getAttribute('name') : __('store::messages.new_product'))

@section('panel_content')
<header class="panel-head">
    <div class="panel-head__text">
        <h1 class="title-page">{{ $product->exists ? $product->getAttribute('name') : __('store::messages.new_product') }}</h1>
        <p class="text-muted">{{ $store->getAttribute('name') }}</p>
    </div>
    <a href="{{ route('panel.stores.products.index', $store) }}" class="button button--ghost">
        <x-ui.icon name="arrow-left"/>
        <span>{{ __('store::messages.back') }}</span>
    </a>
</header>

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="stack stack--loose" data-submit-once>
    @csrf
    @if($product->exists)@method('PUT')@endif

    <section class="card">
        <div class="card__body">
            <div class="field__row field__row--two">
                <div class="field">
                    <label class="field__label" for="product-name">{{ __('store::messages.product_name') }}</label>
                    <input id="product-name" type="text" name="name" value="{{ old('name', $product->getAttribute('name')) }}" class="input" maxlength="120" required>
                    @error('name')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="field__label" for="product-price">{{ __('store::messages.price') }}</label>
                    <span class="input-affix input-affix--end">
                        <input id="product-price" type="number" name="price" min="0" step="0.01" inputmode="decimal" value="{{ old('price', $product->getAttribute('price')) }}" class="input" required>
                        <span class="input-affix__suffix">₺</span>
                    </span>
                    @error('price')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                @if($store->isMarket())
                    <div class="field">
                        <label class="field__label" for="product-unit">{{ __('store::messages.unit') }}</label>
                        <input id="product-unit" type="text" name="unit" value="{{ old('unit', $product->getAttribute('unit')) }}" class="input" maxlength="24" placeholder="{{ __('store::messages.unit_placeholder') }}">
                        @error('unit')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label class="field__label" for="product-stock">{{ __('store::messages.stock') }}</label>
                        <input id="product-stock" type="number" name="stock" min="0" step="1" inputmode="numeric" value="{{ old('stock', $product->getAttribute('stock')) }}" class="input" placeholder="{{ __('store::messages.stock_placeholder') }}">
                        @error('stock')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                @endif
            </div>

            <div class="field">
                <label class="field__label" for="product-description">{{ __('store::messages.description') }}</label>
                <textarea id="product-description" name="description" class="textarea" rows="3" maxlength="500">{{ old('description', $product->getAttribute('description')) }}</textarea>
                @error('description')<p class="field__error">{{ $message }}</p>@enderror
            </div>

            @if($sections->isNotEmpty())
                <div class="field">
                    <label class="field__label" for="product-section">{{ __('store::messages.section') }}</label>
                    <select id="product-section" name="store_section_id" class="select">
                        <option value="">{{ __('store::messages.other_products') }}</option>
                        @foreach($sections as $section)
                            <option value="{{ $section->getKey() }}" @selected((int) old('store_section_id', $product->getAttribute('store_section_id')) === (int) $section->getKey())>{{ $section->getAttribute('name') }}</option>
                        @endforeach
                    </select>
                    @error('store_section_id')<p class="field__error">{{ $message }}</p>@enderror
                </div>
            @endif

            <div class="field">
                <span class="field__label">{{ __('store::messages.photo') }}</span>
                <div class="upload">
                    <div id="product-photo-preview" class="upload__grid">
                        @if($photo)<figure class="upload__preview"><img src="{{ $photo }}" alt=""></figure>@endif
                    </div>
                    <input type="file" name="photo" accept="image/*" class="input" aria-label="{{ __('store::messages.photo') }}" data-image-input data-image-preview="product-photo-preview">
                    @if($photo)
                        <label class="checkbox"><input type="checkbox" name="remove_photo" value="1"><span>{{ __('store::messages.remove_photo') }}</span></label>
                    @endif
                </div>
                @error('photo')<p class="field__error">{{ $message }}</p>@enderror
            </div>

            <label class="checkbox"><input type="checkbox" name="is_available" value="1" @checked($isAvailable)><span>{{ __('store::messages.on_sale') }}</span></label>
        </div>
    </section>

    <section class="card" data-option-editor data-option-limit="{{ config('store.max_option_groups') }}">
        <div class="card__head">
            <div>
                <h2 class="card__title">{{ __('store::messages.options') }}</h2>
                <p class="field__hint">{{ __('store::messages.options_hint') }}</p>
            </div>
            <button type="button" class="button button--secondary button--small" data-option-group-add><x-ui.icon name="plus"/>{{ __('store::messages.add_group') }}</button>
        </div>

        <div data-option-groups>
            @foreach($groups as $index => $group)
                @include('store::merchant.partials.option-group', ['index' => $index, 'group' => $group])
            @endforeach
        </div>

        <template data-option-group-template>
            @include('store::merchant.partials.option-group', ['index' => '__GROUP__', 'group' => ['max' => 1, 'choices' => [[], []]]])
        </template>
        <template data-option-choice-template>
            @include('store::merchant.partials.option-choice', ['index' => '__GROUP__', 'position' => '__CHOICE__', 'choice' => []])
        </template>
        @error('options.*')<div class="card__body"><p class="field__error">{{ $message }}</p></div>@enderror
    </section>

    <div class="row row--wrap">
        <button type="submit" class="button button--primary">{{ __('store::messages.save') }}</button>
    </div>
</form>

@if($product->exists)
    <form method="POST" action="{{ route('panel.stores.products.destroy', [$store, $product]) }}" data-confirm="{{ __('store::messages.remove_product_confirm') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="button button--critical">{{ __('store::messages.remove_product') }}</button>
    </form>
@endif
@endsection
