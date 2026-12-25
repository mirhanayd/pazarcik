@extends('user::layouts.auth')

@section('title', __('site::messages.login'))
@section('auth_title', __('user::messages.welcome_back'))
@section('auth_lead', __('user::messages.login_lead'))

@section('auth_body')
@include('user::auth.partials.login-form')
@endsection

@section('auth_footer')
{{ __('user::messages.no_account') }} <a href="{{ route('register') }}" class="text-link">{{ __('site::messages.register') }}</a><br>
{{ __('store::messages.business_question') }} <a href="{{ route('business.login') }}" class="text-link">{{ __('store::messages.business_login') }}</a>
@endsection
