@foreach($navigation->items() as $item)
    @php($isActive = $navigation->section === $item['key'])
    <a href="{{ $item['url'] }}" class="panel-nav__item {{ $isActive ? 'is-active' : '' }}" @if($isActive) aria-current="page" @endif>
        <x-ui.icon :name="$item['icon']"/>
        <span>{{ $item['label'] }}</span>
        @if($item['count'] > 0)<span class="panel-nav__count panel-nav__count--waiting">{{ $item['count'] }}</span>@endif
    </a>
@endforeach
@foreach($navigation->othersWaiting() as $other)
    <a href="{{ route('business.orders.index', $other) }}" class="panel-nav__item">
        <x-ui.icon :name="$other->isMarket() ? 'basket' : 'utensils'"/>
        <span>{{ $other->getAttribute('name') }}</span>
        <span class="panel-nav__count panel-nav__count--waiting">{{ $navigation->waiting($other) }}</span>
    </a>
@endforeach
