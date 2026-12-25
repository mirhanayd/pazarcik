@extends('user::layouts.auth')

@php
    $chosenType = (string) old('type', $type);
    $chosenDistrict = (int) old('district_id');
@endphp

@section('title', __('store::messages.open_business_account'))
@section('auth_title', __('store::messages.open_business_account'))
@section('auth_lead', auth()->check() ? __('store::messages.register_as', ['name' => auth()->user()->getDisplayName()]) : __('store::messages.register_lead'))

@section('auth_body')
<form method="POST" action="{{ route('business.register') }}" class="stack" data-submit-once>
    @csrf

    <fieldset class="field">
        <legend class="field__label">{{ __('store::messages.store_type') }}</legend>
        <div class="type-choice">
            @foreach(\Modules\Store\Models\Store::types() as $option)
                <label class="type-choice__item">
                    <input type="radio" name="type" value="{{ $option }}" class="visually-hidden" @checked($chosenType === $option)>
                    <x-ui.icon :name="$option === 'market' ? 'basket' : 'utensils'"/>
                    <span>{{ __('store::messages.type_'.$option) }}</span>
                </label>
            @endforeach
        </div>
        @error('type')<p class="field__error">{{ $message }}</p>@enderror
    </fieldset>

    <div class="field">
        <label class="field__label" for="business-name">{{ __('store::messages.store_name') }}</label>
        <input id="business-name" type="text" name="business_name" value="{{ old('business_name') }}" class="input" maxlength="120" required autocomplete="organization" aria-invalid="{{ $errors->has('business_name') ? 'true' : 'false' }}">
        @error('business_name')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label class="field__label" for="business-phone">{{ __('user::messages.phone') }}</label>
        <input id="business-phone" type="tel" name="phone" value="{{ old('phone', $phone) }}" class="input" required autocomplete="tel" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
        @error('phone')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label class="field__label" for="business-district">{{ __('kktc::web.village') }}</label>
        <select id="business-district" name="district_id" class="select" required aria-invalid="{{ $errors->has('district_id') ? 'true' : 'false' }}">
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
        <label class="field__label" for="business-address">{{ __('store::messages.street') }}</label>
        <input id="business-address" type="text" name="address" value="{{ old('address') }}" class="input" maxlength="255" required autocomplete="street-address" aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}">
        @error('address')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    @guest
        <hr class="divider">

        <div class="field">
            <label class="field__label" for="name">{{ __('store::messages.owner_name') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" class="input" maxlength="80" required autocomplete="name" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
            @error('name')<p class="field__error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label class="field__label" for="email">{{ __('user::messages.email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
            @error('email')<p class="field__error">{{ $message }}</p>@enderror
        </div>

        @include('user::auth.partials.new-password')
    @endguest

    <button type="submit" class="button button--primary button--block button--large">{{ __('store::messages.open_account') }}</button>

    @include('user::auth.partials.social-buttons')
</form>
@endsection

@section('auth_footer')
@guest
    {{ __('user::messages.have_account') }} <a href="{{ route('business.login') }}" class="text-link">{{ __('store::messages.business_login') }}</a>
@else
    <a href="{{ route('business.index') }}" class="text-link">{{ __('store::messages.back') }}</a>
@endguest
@endsection
