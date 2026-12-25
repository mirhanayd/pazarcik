@extends('site::layouts.app')

@section('title', __('store::messages.business_account'))

@section('content')
<div class="page">
    <div class="shell stack stack--section">
        <header class="stack stack--tight">
            <h1 class="title-page">{{ __('store::messages.welcome_title') }}</h1>
            <p class="text-lead">{{ __('store::messages.welcome_lead') }}</p>
        </header>

        <div class="grid grid--halves">
            @foreach(\Modules\Store\Models\Store::types() as $type)
                <section class="card">
                    <div class="card__body account-choice">
                        <x-ui.icon :name="$type === 'market' ? 'basket' : 'utensils'"/>
                        <h2 class="title-section">{{ __('store::messages.type_'.$type) }}</h2>
                        <p class="text-body">{{ __('store::messages.welcome_'.$type) }}</p>
                        <a href="{{ route('business.register', ['type' => $type]) }}" class="button button--primary button--block">{{ __('store::messages.open_account_'.$type) }}</a>
                    </div>
                </section>
            @endforeach
        </div>

        @guest
            <p class="text-body">{{ __('user::messages.have_account') }} <a href="{{ route('business.login') }}" class="text-link">{{ __('store::messages.business_login') }}</a></p>
        @endguest
    </div>
</div>
@endsection
