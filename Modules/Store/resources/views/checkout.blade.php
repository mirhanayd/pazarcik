@extends('site::layouts.app')

@section('title', __('store::messages.checkout'))
@section('service', $store->getAttribute('type'))

@section('content')
<div class="shell page">
    <div class="stack stack--loose">
        <header class="panel-head__text">
            <h1 class="title-page">{{ __('store::messages.checkout') }}</h1>
            <p class="text-muted"><a href="{{ route('stores.show', $store) }}" class="text-link">{{ $store->getAttribute('name') }}</a></p>
        </header>

        @unless($store->isOpen())
            <div class="alert alert--caution" role="status">
                <x-ui.icon name="clock"/>
                <span>{{ __('store::messages.store_not_open') }} {{ $store->availabilityLabel() }}.</span>
            </div>
        @endunless

        <div class="grid grid--split" data-cart-root>
            <form method="POST" action="{{ route('stores.checkout.store', $store) }}" id="checkout-form" class="card" data-submit-once>
                @csrf
                <input type="hidden" name="request_key" value="{{ old('request_key', $requestKey) }}">

                <div class="card__head"><h2 class="card__title">{{ __('store::messages.delivery_details') }}</h2></div>
                <div class="card__body">
                    <div class="field__row field__row--two">
                        <div class="field">
                            <label class="field__label" for="checkout-name">{{ __('user::messages.name') }}</label>
                            <input id="checkout-name" type="text" name="name" value="{{ old('name', $prefill['name']) }}" class="input" maxlength="120" autocomplete="name" required>
                            @error('name')<p class="field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label class="field__label" for="checkout-phone">{{ __('user::messages.phone') }}</label>
                            <input id="checkout-phone" type="tel" name="phone" value="{{ old('phone', $prefill['phone']) }}" class="input" autocomplete="tel" required>
                            @error('phone')<p class="field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="field">
                        <label class="field__label" for="checkout-district">{{ __('kktc::web.village') }}</label>
                        <select id="checkout-district" name="district_id" class="select" required>
                            <option value="">{{ __('kktc::web.choose') }}</option>
                            @foreach($districts as $city => $villages)
                                <optgroup label="{{ $city }}">
                                    @foreach($villages as $id => $name)
                                        <option value="{{ $id }}" @selected((int) old('district_id', $prefill['district_id']) === $id)>{{ $name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <p class="field__hint">{{ __('store::messages.only_delivery_area') }}</p>
                        @error('district_id')<p class="field__error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="checkout-address">{{ __('store::messages.address') }}</label>
                        <textarea id="checkout-address" name="address" class="textarea" rows="3" maxlength="255" autocomplete="street-address" placeholder="{{ __('store::messages.address_placeholder') }}" required>{{ old('address', $prefill['address']) }}</textarea>
                        @error('address')<p class="field__error">{{ $message }}</p>@enderror
                    </div>

                    <fieldset class="field">
                        <legend class="field__label">{{ __('store::messages.payment') }}</legend>
                        @foreach($store->paymentMethods() as $method)
                            <label class="radio">
                                <input type="radio" name="payment_method" value="{{ $method }}" @checked(old('payment_method', $prefill['payment_method']) === $method) required>
                                <span>{{ __('store::messages.payment_'.$method) }}</span>
                            </label>
                        @endforeach
                        @error('payment_method')<p class="field__error">{{ $message }}</p>@enderror
                    </fieldset>

                    <div class="field">
                        <label class="field__label" for="checkout-note">{{ __('store::messages.order_note') }}</label>
                        <input id="checkout-note" type="text" name="note" value="{{ old('note') }}" class="input" maxlength="280" placeholder="{{ __('store::messages.order_note_placeholder') }}">
                        @error('note')<p class="field__error">{{ $message }}</p>@enderror
                    </div>

                    <p class="text-meta">{{ __('store::messages.privacy_hint') }}</p>
                </div>
            </form>

            <aside class="sticky-aside" data-cart aria-live="polite">
                @include('store::partials.cart', ['store' => $store, 'basket' => $basket, 'checkout' => true])
            </aside>
        </div>
    </div>
</div>
@endsection
