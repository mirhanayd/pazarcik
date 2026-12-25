@extends('user::layouts.auth')

@section('title', __('store::messages.business_login'))
@section('auth_title', __('store::messages.business_login'))
@section('auth_lead', __('store::messages.business_login_lead'))

@section('auth_body')
@include('user::auth.partials.login-form')
@endsection

@section('auth_footer')
{{ __('store::messages.no_business_account') }} <a href="{{ route('business.index') }}" class="text-link">{{ __('store::messages.open_business_account') }}</a>
@endsection
