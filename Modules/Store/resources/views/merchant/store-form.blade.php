@extends('panel::layouts.panel', ['panelSection' => 'stores'])

@php
    $type = (string) $store->getAttribute('type');
    $action = $store->exists ? route('panel.stores.update', $store) : route('panel.stores.store');
    $hours = is_array(old('hours')) ? \Modules\Store\Support\OpeningHours::fromForm(old('hours')) : $store->hours();
    $chosenCategories = (array) old('categories', $store->getAttribute('categories') ?? []);
    $chosenDistricts = array_map(intval(...), (array) old('delivery_district_ids', $store->deliveryDistrictIds()));
    $chosenDistrict = (int) old('district_id', $store->getAttribute('district_id'));
    $cover = $store->exists ? $store->coverUrl('wide') : null;
    $flag = static fn (string $name): bool => old('name') !== null ? (bool) old($name) : (bool) $store->getAttribute($name);
    $plain = static fn (mixed $amount): string => $amount === null ? '' : rtrim(rtrim((string) $amount, '0'), '.');
@endphp

@section('title', $store->exists ? $store->getAttribute('name') : __('store::messages.join'))

@section('panel_content')
@if($store->exists)
    @include('store::merchant.partials.head', ['store' => $store, 'tab' => 'settings'])
@else
    <header class="panel-head__text">
        <h1 class="title-page">{{ __('store::messages.join') }}</h1>
        <p class="text-muted">{{ __('store::messages.join_hint') }}</p>
    </header>

    <nav class="chip-row" aria-label="{{ __('store::messages.store_type') }}">
        @foreach(\Modules\Store\Models\Store::types() as $option)
            <a href="{{ route('panel.stores.create', ['type' => $option]) }}" class="pill {{ $type === $option ? 'is-active' : '' }}">{{ __('store::messages.type_'.$option) }}</a>
        @endforeach
    </nav>
@endif

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="stack stack--loose" data-submit-once>
    @csrf
    @if($store->exists)
        @method('PUT')
    @else
        <input type="hidden" name="type" value="{{ $type }}">
    @endif

    <section class="card">
        <div class="card__head"><h2 class="card__title">{{ __('store::messages.about_store') }}</h2></div>
        <div class="card__body">
            <div class="field__row field__row--two">
                <div class="field">
                    <label class="field__label" for="store-name">{{ __('store::messages.store_name') }}</label>
                    <input id="store-name" type="text" name="name" value="{{ old('name', $store->getAttribute('name')) }}" class="input" maxlength="120" required>
                    @error('name')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="field__label" for="store-phone">{{ __('user::messages.phone') }}</label>
                    <input id="store-phone" type="tel" name="phone" value="{{ old('phone', $store->getAttribute('phone')) }}" class="input" autocomplete="tel" required>
                    @error('phone')<p class="field__error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="field">
                <label class="field__label" for="store-description">{{ __('store::messages.description') }}</label>
                <textarea id="store-description" name="description" class="textarea" rows="3" maxlength="500">{{ old('description', $store->getAttribute('description')) }}</textarea>
                @error('description')<p class="field__error">{{ $message }}</p>@enderror
            </div>

            <fieldset class="field">
                <legend class="field__label">{{ __('store::messages.categories_limit', ['count' => config('store.max_categories')]) }}</legend>
                <div class="choice-grid" data-choice-group data-choice-min="1" data-choice-max="{{ config('store.max_categories') }}" data-choice-message="{{ __('store::messages.choice_needed') }}">
                    @foreach($categories as $category)
                        <label class="checkbox">
                            <input type="checkbox" name="categories[]" value="{{ $category }}" @checked(in_array($category, $chosenCategories, true))>
                            <span>{{ __('store::messages.category_'.$category) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('categories')<p class="field__error">{{ $message }}</p>@enderror
            </fieldset>

            <div class="field">
                <span class="field__label">{{ __('store::messages.cover') }}</span>
                <div class="upload">
                    <div id="store-cover-preview" class="upload__grid">
                        @if($cover)<figure class="upload__preview"><img src="{{ $cover }}" alt=""></figure>@endif
                    </div>
                    <input type="file" name="cover" accept="image/*" class="input" aria-label="{{ __('store::messages.cover') }}" data-image-input data-image-preview="store-cover-preview">
                </div>
                @error('cover')<p class="field__error">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card__head"><h2 class="card__title">{{ __('store::messages.address') }}</h2></div>
        <div class="card__body">
            <div class="field__row field__row--two">
                <div class="field">
                    <label class="field__label" for="store-district">{{ __('kktc::web.village') }}</label>
                    <select id="store-district" name="district_id" class="select" required>
                        <option value="">{{ __('kktc::web.choose') }}</option>
                        @foreach($districts as $city => $villages)
                            <optgroup label="{{ $city }}">
                                @foreach($villages as $id => $name)
                                    <option value="{{ $id }}" @selected($chosenDistrict === $id)>{{ $name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('district_id')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="field__label" for="store-address">{{ __('store::messages.street') }}</label>
                    <input id="store-address" type="text" name="address" value="{{ old('address', $store->getAttribute('address')) }}" class="input" maxlength="255" required>
                    @error('address')<p class="field__error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card__head"><h2 class="card__title">{{ __('store::messages.delivery') }}</h2></div>
        <div class="card__body">
            <fieldset class="field">
                <legend class="field__label">{{ __('store::messages.delivery_area') }}</legend>
                @foreach($districts as $city => $villages)
                    @php($chosen = count(array_intersect(array_keys($villages), $chosenDistricts)))
                    <details class="area" data-check-all-group @if($chosen > 0) open @endif>
                        <summary class="area__head">
                            <span>{{ $city }}</span>
                            <span class="text-meta" data-check-count>{{ $chosen }} / {{ count($villages) }}</span>
                        </summary>
                        <div class="choice-grid">
                            <label class="checkbox"><input type="checkbox" data-check-all><strong>{{ __('store::messages.all_villages') }}</strong></label>
                            @foreach($villages as $id => $name)
                                <label class="checkbox">
                                    <input type="checkbox" name="delivery_district_ids[]" value="{{ $id }}" @checked(in_array($id, $chosenDistricts, true))>
                                    <span>{{ $name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </details>
                @endforeach
                @error('delivery_district_ids')<p class="field__error">{{ $message }}</p>@enderror
            </fieldset>

            <div class="field__row field__row--two">
                <div class="field">
                    <label class="field__label" for="store-minimum">{{ __('store::messages.minimum_order') }}</label>
                    <span class="input-affix input-affix--end">
                        <input id="store-minimum" type="number" name="minimum_order" min="0" step="0.01" inputmode="decimal" value="{{ old('minimum_order', $plain($store->getAttribute('minimum_order'))) }}" class="input" required>
                        <span class="input-affix__suffix">₺</span>
                    </span>
                    @error('minimum_order')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="field__label" for="store-minutes">{{ __('store::messages.delivery_time') }}</label>
                    <span class="input-affix input-affix--end">
                        <input id="store-minutes" type="number" name="delivery_minutes" min="10" max="240" step="5" inputmode="numeric" value="{{ old('delivery_minutes', $store->getAttribute('delivery_minutes')) }}" class="input" required>
                        <span class="input-affix__suffix">{{ __('store::messages.minutes_unit') }}</span>
                    </span>
                    @error('delivery_minutes')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="field__label" for="store-fee">{{ __('store::messages.delivery_fee') }}</label>
                    <span class="input-affix input-affix--end">
                        <input id="store-fee" type="number" name="delivery_fee" min="0" step="0.01" inputmode="decimal" value="{{ old('delivery_fee', $plain($store->getAttribute('delivery_fee'))) }}" class="input" required>
                        <span class="input-affix__suffix">₺</span>
                    </span>
                    @error('delivery_fee')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label class="field__label" for="store-free-over">{{ __('store::messages.free_delivery_over') }}</label>
                    <span class="input-affix input-affix--end">
                        <input id="store-free-over" type="number" name="free_delivery_over" min="1" step="0.01" inputmode="decimal" value="{{ old('free_delivery_over', $plain($store->getAttribute('free_delivery_over'))) }}" class="input" placeholder="{{ __('kktc::web.optional') }}">
                        <span class="input-affix__suffix">₺</span>
                    </span>
                    @error('free_delivery_over')<p class="field__error">{{ $message }}</p>@enderror
                </div>
            </div>

            <fieldset class="field">
                <legend class="field__label">{{ __('store::messages.payment') }}</legend>
                <label class="checkbox"><input type="checkbox" name="accepts_cash" value="1" @checked($flag('accepts_cash'))><span>{{ __('store::messages.payment_cash') }}</span></label>
                <label class="checkbox"><input type="checkbox" name="accepts_card" value="1" @checked($flag('accepts_card'))><span>{{ __('store::messages.payment_card') }}</span></label>
                @error('accepts_card')<p class="field__error">{{ $message }}</p>@enderror
            </fieldset>
        </div>
    </section>

    <section class="card">
        <div class="card__head"><h2 class="card__title">{{ __('store::messages.opening_hours') }}</h2></div>
        <div class="card__body">
            @foreach(\Modules\Store\Support\OpeningHours::DAYS as $day)
                @php($range = $hours->forDay($day))
                <div class="hours-row">
                    <label class="checkbox">
                        <input type="checkbox" name="hours[{{ $day }}][open]" value="1" @checked($range !== null)>
                        <span>{{ __('store::messages.day_'.$day) }}</span>
                    </label>
                    <input type="time" name="hours[{{ $day }}][from]" value="{{ $range['from'] ?? '10:00' }}" class="input" aria-label="{{ __('store::messages.day_'.$day) }} · {{ __('store::messages.opens') }}">
                    <input type="time" name="hours[{{ $day }}][to]" value="{{ $range['to'] ?? '22:00' }}" class="input" aria-label="{{ __('store::messages.day_'.$day) }} · {{ __('store::messages.closes') }}">
                </div>
            @endforeach
            <p class="field__hint">{{ __('store::messages.hours_hint') }}</p>
            @error('hours')<p class="field__error">{{ $message }}</p>@enderror
        </div>
    </section>

    <div class="row row--wrap">
        <button type="submit" class="button button--primary">{{ $store->exists ? __('store::messages.save') : __('store::messages.send_application') }}</button>
    </div>
</form>

@if($store->exists)
    <form method="POST" action="{{ route('panel.stores.destroy', $store) }}" data-confirm="{{ __('store::messages.close_store_confirm') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="button button--critical">{{ __('store::messages.close_store') }}</button>
    </form>
@endif
@endsection
