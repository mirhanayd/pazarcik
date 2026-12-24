@php
    $currency = (string) $store->getAttribute('currency');
    $money = static fn (int $minor): string => \Modules\Store\Support\Money::minorLabel($minor, $currency);
    $missing = $basket->missingForMinimum();
@endphp

@if($basket->isEmpty())
    <section class="card">
        <div class="card__body">
            <p class="text-muted">{{ __('store::messages.cart_empty') }}</p>
            @if($checkout)
                <a href="{{ route('stores.show', $store) }}" class="button button--secondary">{{ __('store::messages.back_to_store') }}</a>
            @endif
        </div>
    </section>
@else
    <section class="card">
        <div class="card__head">
            <h2 class="card__title">{{ __('store::messages.cart') }}</h2>
            @if($checkout)
                <a href="{{ route('stores.show', $store) }}" class="text-link">{{ __('store::messages.add_more') }}</a>
            @endif
        </div>

        <div class="cart-lines">
            @foreach($basket->lines as $line)
                <div class="cart-line">
                    <div class="cart-line__main">
                        <p class="cart-line__name">{{ $line['name'] !== '' ? $line['name'] : __('store::messages.removed_product') }}</p>
                        @if($line['choices'] !== [])
                            <p class="text-meta">{{ implode(', ', array_column($line['choices'], 'name')) }}</p>
                        @endif
                        @if($line['note'] !== null)
                            <p class="text-meta">{{ __('store::messages.note') }}: {{ $line['note'] }}</p>
                        @endif
                        @if($line['problem'] !== null)
                            <p class="field__error">{{ __('store::messages.problem_'.$line['problem']) }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('stores.cart.update', [$store, $line['key']]) }}" class="stepper" data-cart-form>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="checkout" value="{{ (int) $checkout }}">
                        <button type="submit" name="quantity" value="{{ $line['quantity'] - 1 }}" class="stepper__button" aria-label="{{ __('store::messages.decrease') }}"><x-ui.icon :name="$line['quantity'] > 1 ? 'minus' : 'trash'"/></button>
                        <span class="stepper__value">{{ $line['quantity'] }}</span>
                        <button type="submit" name="quantity" value="{{ min($line['quantity'] + 1, (int) config('store.max_quantity')) }}" class="stepper__button" aria-label="{{ __('store::messages.increase') }}"><x-ui.icon name="plus"/></button>
                    </form>

                    <span class="cart-line__total">{{ $line['problem'] === null ? $money($line['total']) : '—' }}</span>
                </div>
            @endforeach
        </div>

        <div class="card__foot stack">
            <dl class="totals">
                <div class="totals__row"><dt>{{ __('store::messages.subtotal') }}</dt><dd>{{ $money($basket->subtotal) }}</dd></div>
                <div class="totals__row"><dt>{{ __('store::messages.delivery') }}</dt><dd>{{ $basket->deliveryFee > 0 ? $money($basket->deliveryFee) : __('store::messages.free') }}</dd></div>
                <div class="totals__row totals__row--sum"><dt>{{ __('store::messages.total') }}</dt><dd>{{ $money($basket->total()) }}</dd></div>
            </dl>

            @if($missing > 0)
                <p class="text-muted">{{ __('store::messages.minimum_not_met', ['amount' => $money($missing)]) }}</p>
            @endif

            @if($checkout)
                <input type="hidden" name="total" value="{{ $basket->total() }}" form="checkout-form">
                <button type="submit" form="checkout-form" class="button button--primary button--block" @disabled(! $basket->isReady() || ! $store->isOpen())>{{ __('store::messages.place_order') }}</button>
            @else
                <a href="{{ route('stores.checkout', $store) }}" class="button button--primary button--block">{{ __('store::messages.go_to_checkout') }}</a>
            @endif
        </div>
    </section>

    @unless($checkout)
        <div class="action-bar">
            <a href="{{ route('stores.checkout', $store) }}" class="button button--primary cart-bar">
                <x-ui.icon name="bag"/>
                <span>{{ trans_choice('store::messages.items', $basket->count(), ['count' => $basket->count()]) }}</span>
                <span class="spacer"></span>
                <span>{{ $money($basket->total()) }}</span>
            </a>
        </div>
    @endunless
@endif
