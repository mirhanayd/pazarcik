@if($orders->isEmpty())
    <x-ui.empty-state icon="bag" :title="__('store::messages.no_open_orders')" :text="__('store::messages.no_open_orders_hint')"/>
@endif

@foreach($orders->groupBy(fn ($order): string => $order->status()) as $status => $group)
    <section class="section">
        <h2 class="title-section">{{ __('store::messages.status_'.$status) }} ({{ $group->count() }})</h2>
        <div class="grid grid--orders">
            @foreach($group as $order)
                <article class="card order-card">
                    <div class="card__head">
                        <h3 class="card__title">{{ $order->getAttribute('code') }}</h3>
                        <span class="text-meta">
                            {{ $order->getAttribute('created_at')->format('H:i') }}
                            @if($order->isPending())
                                · {{ __('store::messages.answer_by', ['time' => $order->answerDueAt()->format('H:i')]) }}
                            @elseif($order->expectedAt())
                                · {{ __('store::messages.expected_around', ['time' => $order->expectedAt()->format('H:i')]) }}
                            @endif
                        </span>
                    </div>

                    @include('store::partials.order-items', ['order' => $order])

                    <div class="card__body">
                        @if(filled($order->getAttribute('note')))
                            <p class="order-card__note">{{ $order->getAttribute('note') }}</p>
                        @endif
                        <p class="text-body">
                            <strong>{{ $order->getAttribute('customer_name') }}</strong> ·
                            <a href="tel:{{ preg_replace('/[^+0-9]/', '', (string) $order->getAttribute('customer_phone')) }}" class="text-link">{{ $order->getAttribute('customer_phone') }}</a><br>
                            {{ $order->getAttribute('address') }}, {{ $order->placeLabel() }}<br>
                            {{ __('store::messages.payment_'.$order->getAttribute('payment_method')) }}
                        </p>

                        @if($order->isPending())
                            <form method="POST" action="{{ route('panel.stores.orders.update', [$store, $order, 'accept']) }}" class="input-group" data-submit-once>
                                @csrf
                                <label class="visually-hidden" for="minutes-{{ $order->getKey() }}">{{ __('store::messages.delivery_time') }}</label>
                                <select id="minutes-{{ $order->getKey() }}" name="minutes" class="select">
                                    @foreach(collect([...config('store.preparation_minutes'), (int) $store->getAttribute('delivery_minutes')])->unique()->sort() as $minutes)
                                        <option value="{{ $minutes }}" @selected($minutes === (int) $store->getAttribute('delivery_minutes'))>{{ __('store::messages.minutes', ['count' => $minutes]) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="button button--primary">{{ __('store::messages.accept') }}</button>
                            </form>
                        @elseif($order->status() === 'preparing')
                            <form method="POST" action="{{ route('panel.stores.orders.update', [$store, $order, 'dispatch']) }}" data-submit-once>
                                @csrf
                                <button type="submit" class="button button--primary button--block">{{ __('store::messages.mark_dispatched') }}</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('panel.stores.orders.update', [$store, $order, 'complete']) }}" data-submit-once>
                                @csrf
                                <button type="submit" class="button button--primary button--block">{{ __('store::messages.mark_delivered') }}</button>
                            </form>
                        @endif

                        <details>
                            <summary class="text-link">{{ $order->isPending() ? __('store::messages.reject') : __('store::messages.cancel_order') }}</summary>
                            <form method="POST" action="{{ route('panel.stores.orders.update', [$store, $order, 'cancel']) }}" class="input-group order-card__cancel" data-submit-once>
                                @csrf
                                <label class="visually-hidden" for="reason-{{ $order->getKey() }}">{{ __('store::messages.reason') }}</label>
                                <select id="reason-{{ $order->getKey() }}" name="reason" class="select">
                                    @foreach(\Modules\Store\Http\Requests\OrderActionRequest::REASONS as $reason)
                                        <option value="{{ $reason }}">{{ __('store::messages.reason_'.$reason) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="button button--critical">{{ $order->isPending() ? __('store::messages.reject') : __('store::messages.cancel') }}</button>
                            </form>
                        </details>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endforeach
