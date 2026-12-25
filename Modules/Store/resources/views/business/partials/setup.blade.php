@if($store->isDraft())
    @php
        $type = (string) $store->getAttribute('type');
        $tasks = [
            'details' => [__('store::messages.about_store'), __('store::messages.setup_details'), route('business.settings', $store)],
            'products' => [__('store::messages.products_'.$type), __('store::messages.setup_products'), route('business.products.create', $store)],
        ];
    @endphp
    <section class="card">
        <div class="card__head"><h2 class="card__title">{{ __('store::messages.setup_title') }}</h2></div>
        @if(filled($store->getAttribute('review_note')))
            <p class="setup__note" role="status"><strong>{{ __('store::messages.setup_note') }}:</strong> {{ $store->getAttribute('review_note') }}</p>
        @endif
        <div class="setup">
            @foreach($tasks as $key => [$label, $hint, $url])
                <a href="{{ $url }}" class="setup__step {{ $steps[$key] ? 'is-done' : '' }}">
                    <span class="setup__mark">@if($steps[$key])<x-ui.icon name="check"/>@else{{ $loop->iteration }}@endif</span>
                    <span class="setup__text">
                        <strong>{{ $label }}</strong>
                        <span class="text-meta">{{ $steps[$key] ? __('store::messages.setup_done') : $hint }}</span>
                    </span>
                    <x-ui.icon name="chevron-right" class="setup__arrow"/>
                </a>
            @endforeach
        </div>
        <form method="POST" action="{{ route('business.submit', $store) }}" class="card__foot row row--wrap" data-submit-once>
            @csrf
            <button type="submit" class="button button--primary" @disabled(in_array(false, $steps, true))>{{ __('store::messages.setup_submit') }}</button>
            <span class="text-meta">{{ __('store::messages.setup_submit_hint') }}</span>
        </form>
    </section>
@elseif(! $store->isApproved())
    <div class="alert alert--caution" role="status">
        <x-ui.icon name="clock"/>
        <span>{{ __('store::messages.store_status_'.$store->getAttribute('status').'_hint') }}</span>
    </div>
@endif
