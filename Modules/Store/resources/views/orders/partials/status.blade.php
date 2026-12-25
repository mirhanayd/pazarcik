@php
    $store = $order->store;
    $expectedAt = $order->expectedAt();
@endphp

<header class="panel-head">
    <div class="panel-head__text">
        <h1 class="title-page">{{ __('store::messages.headline_'.$order->status()) }}</h1>
        <p class="text-muted">
            @if($order->isPending())
                {{ __('store::messages.waiting_for_store', ['time' => $order->answerDueAt()->format('H:i')]) }}
            @elseif($order->isCancelled())
                {{ $order->cancellationLabel(auth()->id()) }}
            @elseif($order->isOpen() && $expectedAt)
                {{ __('store::messages.expected_around', ['time' => $expectedAt->format('H:i')]) }}
            @else
                {{ $order->getAttribute('delivered_at')?->isoFormat('D MMMM HH:mm') }}
            @endif
        </p>
    </div>

    @if($order->isPending())
        <form method="POST" action="{{ route('panel.orders.cancel', $order) }}" data-confirm="{{ __('store::messages.cancel_confirm') }}">
            @csrf
            <button type="submit" class="button button--critical">{{ __('store::messages.cancel_order') }}</button>
        </form>
    @elseif(! $order->isOpen() && ! $store->trashed() && $store->isApproved())
        <form method="POST" action="{{ route('panel.orders.reorder', $order) }}">
            @csrf
            <button type="submit" class="button button--secondary">{{ __('store::messages.reorder') }}</button>
        </form>
    @endif
</header>

@unless($order->isCancelled())
    <ol class="steps">
        @foreach($order->timeline() as $step)
            <li class="steps__item {{ $step['at'] ? 'is-done' : '' }}">
                <span class="steps__dot"></span>
                <span class="steps__label">{{ $step['label'] }}</span>
                <span class="text-meta">{{ $step['at']?->format('H:i') }}</span>
            </li>
        @endforeach
    </ol>
@endunless

@if($order->canBeReviewed())
    <section class="card">
        <div class="card__head"><h2 class="card__title">{{ __('store::messages.how_was_it') }}</h2></div>
        <form method="POST" action="{{ route('panel.orders.review', $order) }}" class="card__body">
            @csrf
            <div class="field">
                <span class="rating-input" data-rating-input>
                    <input type="hidden" name="rating" value="{{ old('rating', 0) }}" data-rating-value>
                    @for($star = 1; $star <= 5; $star++)
                        <button type="button" class="rating-input__star" data-rating-star aria-label="{{ $star }}"><x-ui.icon name="star" stroke="none"/></button>
                    @endfor
                </span>
                @error('rating')<p class="field__error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label class="field__label" for="order-review">{{ __('store::messages.review_text') }}</label>
                <textarea id="order-review" name="review" class="textarea" rows="3" maxlength="500">{{ old('review') }}</textarea>
            </div>
            <button type="submit" class="button button--primary">{{ __('store::messages.send_review') }}</button>
        </form>
    </section>
@endif

<div class="grid grid--split">
    <section class="card">
        <div class="card__head">
            <h2 class="card__title">
                @if($store->trashed() || ! $store->isApproved())
                    {{ $store->getAttribute('name') }}
                @else
                    <a href="{{ route('stores.show', $store) }}">{{ $store->getAttribute('name') }}</a>
                @endif
            </h2>
            <a href="tel:{{ preg_replace('/[^+0-9]/', '', (string) $store->getAttribute('phone')) }}" class="button button--secondary button--small"><x-ui.icon name="phone"/>{{ __('store::messages.call') }}</a>
        </div>
        @include('store::partials.order-items', ['order' => $order])
    </section>

    <section class="card">
        <div class="card__head"><h2 class="card__title">{{ __('store::messages.delivery_details') }}</h2></div>
        <div class="card__body">
            <p class="text-body">{{ $order->getAttribute('customer_name') }}<br>{{ $order->getAttribute('customer_phone') }}</p>
            <p class="text-body">{{ $order->getAttribute('address') }}<br>{{ $order->placeLabel() }}</p>
            <p class="text-body">{{ __('store::messages.payment_'.$order->getAttribute('payment_method')) }}</p>
            @if(filled($order->getAttribute('note')))
                <p class="text-muted">{{ $order->getAttribute('note') }}</p>
            @endif
            @if($order->getAttribute('rating') !== null)
                <x-ui.rating :average="$order->getAttribute('rating')" :total="1" :show-count="false"/>
            @endif
            <p class="text-meta">{{ __('store::messages.order_number', ['code' => $order->getAttribute('code')]) }} · {{ $order->getAttribute('created_at')->isoFormat('D MMMM HH:mm') }}</p>
        </div>
    </section>
</div>
