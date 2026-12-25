@php
    $id = (int) $product->getKey();
    $photo = $product->photoUrl();
    $groups = $product->optionGroups()->toArray();
    $orderable = $canOrder && $product->isOrderable();
@endphp

<article class="product-row {{ $product->isOrderable() ? '' : 'is-unavailable' }}" data-product-name="{{ $product->getAttribute('name') }} {{ $product->getAttribute('description') }}">
    @if($photo)
        <img src="{{ $photo }}" alt="" class="product-row__photo" width="480" height="480" loading="lazy" decoding="async">
    @endif

    <div class="product-row__main">
        <h3 class="product-row__name">{{ $product->getAttribute('name') }}</h3>
        @if(filled($product->getAttribute('description')))
            <p class="text-muted text-clamp-2">{{ $product->getAttribute('description') }}</p>
        @endif
        <p class="product-row__price">
            {{ $product->priceLabel() }}
            @if(filled($product->getAttribute('unit')))<span class="text-meta">/ {{ $product->getAttribute('unit') }}</span>@endif
        </p>
    </div>

    @if(! $product->isOrderable())
        <span class="badge">{{ __('store::messages.sold_out') }}</span>
    @elseif($orderable && $groups === [])
        <form method="POST" action="{{ route('stores.cart.store', $store) }}" data-cart-form>
            @csrf
            <input type="hidden" name="product_id" value="{{ $id }}">
            <input type="hidden" name="quantity" value="1">
            <button type="submit" class="button button--secondary button--icon" aria-label="{{ __('store::messages.add_named', ['name' => $product->getAttribute('name')]) }}"><x-ui.icon name="plus"/></button>
        </form>
    @elseif($orderable)
        <button type="button" class="button button--secondary button--icon" data-dialog-open="product-{{ $id }}" aria-label="{{ __('store::messages.add_named', ['name' => $product->getAttribute('name')]) }}"><x-ui.icon name="plus"/></button>

        <dialog id="product-{{ $id }}" class="sheet" aria-labelledby="product-{{ $id }}-title">
            <form method="POST" action="{{ route('stores.cart.store', $store) }}" data-cart-form>
                @csrf
                <input type="hidden" name="product_id" value="{{ $id }}">

                <div class="card__head">
                    <h2 class="card__title" id="product-{{ $id }}-title">{{ $product->getAttribute('name') }}</h2>
                    <button type="button" class="icon-button" data-dialog-close aria-label="{{ __('site::messages.close') }}"><x-ui.icon name="close"/></button>
                </div>

                <div class="sheet__body">
                    @foreach($groups as $group)
                        @php($single = $group['max'] === 1 && $group['min'] === 1)
                        <fieldset
                            class="field"
                            @unless($single)
                                data-choice-group
                                data-choice-min="{{ $group['min'] }}"
                                data-choice-max="{{ $group['max'] }}"
                                data-choice-message="{{ __('store::messages.choice_needed') }}"
                            @endunless
                        >
                            <legend class="field__label">
                                {{ $group['name'] }}
                                <span class="field__hint">
                                    {{ $group['min'] > 0 ? __('store::messages.required') : __('kktc::web.optional') }}@unless($single) · {{ __('store::messages.up_to', ['count' => $group['max']]) }}@endunless
                                </span>
                            </legend>
                            @foreach($group['choices'] as $choice)
                                <label class="{{ $single ? 'radio' : 'checkbox' }}">
                                    <input
                                        type="{{ $single ? 'radio' : 'checkbox' }}"
                                        name="{{ $single ? 'choices['.$group['key'].']' : 'choices[]' }}"
                                        value="{{ $choice['key'] }}"
                                        @required($single && $group['min'] > 0)
                                    >
                                    <span>{{ $choice['name'] }}</span>
                                    @if((float) $choice['price'] > 0)
                                        <span class="spacer"></span>
                                        <span class="text-muted">+{{ \Modules\Store\Support\Money::label($choice['price'], (string) $store->getAttribute('currency')) }}</span>
                                    @endif
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach

                    <div class="field__row field__row--two">
                        <div class="field">
                            <label class="field__label" for="quantity-{{ $id }}">{{ __('store::messages.quantity') }}</label>
                            <input id="quantity-{{ $id }}" type="number" name="quantity" value="1" min="1" max="{{ config('store.max_quantity') }}" inputmode="numeric" class="input" required>
                        </div>
                        <div class="field">
                            <label class="field__label" for="note-{{ $id }}">{{ __('store::messages.note') }}</label>
                            <input id="note-{{ $id }}" type="text" name="note" maxlength="140" class="input" placeholder="{{ __('store::messages.note_placeholder') }}">
                        </div>
                    </div>
                </div>

                <div class="card__foot">
                    <button type="submit" class="button button--primary button--block">{{ __('store::messages.add_to_cart') }}</button>
                </div>
            </form>
        </dialog>
    @endif
</article>
