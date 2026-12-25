@extends('user::layouts.auth')

@section('title', __('site::messages.register'))
@section('auth_title', __('user::messages.create_account'))
@section('auth_lead', __('user::messages.register_lead'))

@section('auth_body')
<form method="POST" action="{{ route('register') }}" class="stack">
    @csrf

    <div class="field">
        <label class="field__label" for="name">{{ __('user::messages.name') }}</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" class="input" required autofocus autocomplete="name"
               aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
        @error('name')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label class="field__label" for="email">{{ __('user::messages.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autocomplete="username"
               aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
        @error('email')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label class="field__label" for="phone">{{ __('user::messages.phone') }}</label>
        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="input" autocomplete="tel"
               aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
        @error('phone')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    @include('user::auth.partials.new-password')

    <button type="submit" class="button button--primary button--block button--large">{{ __('site::messages.register') }}</button>

    @include('user::auth.partials.social-buttons')
</form>
@endsection

@section('auth_footer')
{{ __('user::messages.have_account') }} <a href="{{ route('login') }}" class="text-link">{{ __('site::messages.login') }}</a><br>
{{ __('store::messages.business_question') }} <a href="{{ route('business.index') }}" class="text-link">{{ __('store::messages.open_business_account') }}</a>
@endsection
