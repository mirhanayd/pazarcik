<ul class="cart-lines">
    @foreach($order->items as $item)
        <li class="cart-line">
            <strong class="cart-line__quantity">{{ $item->getAttribute('quantity') }}×</strong>
            <div class="cart-line__main">
                <p class="cart-line__name">
                    {{ $item->getAttribute('name') }}
                    @if(filled($item->getAttribute('unit')))<span class="text-meta">{{ $item->getAttribute('unit') }}</span>@endif
                </p>
                @if($item->choicesLabel() !== '')<p class="text-meta">{{ $item->choicesLabel() }}</p>@endif
                @if(filled($item->getAttribute('note')))<p class="text-meta">{{ __('store::messages.note') }}: {{ $item->getAttribute('note') }}</p>@endif
            </div>
            <span class="cart-line__total">{{ \Modules\Store\Support\Money::label($item->getAttribute('total'), (string) $order->getAttribute('currency')) }}</span>
        </li>
    @endforeach
</ul>
<div class="card__foot">
    <dl class="totals">
        <div class="totals__row"><dt>{{ __('store::messages.subtotal') }}</dt><dd>{{ $order->money('subtotal') }}</dd></div>
        <div class="totals__row"><dt>{{ __('store::messages.delivery') }}</dt><dd>{{ (float) $order->getAttribute('delivery_fee') > 0 ? $order->money('delivery_fee') : __('store::messages.free') }}</dd></div>
        <div class="totals__row totals__row--sum"><dt>{{ __('store::messages.total') }}</dt><dd>{{ $order->money('total') }}</dd></div>
    </dl>
</div>
