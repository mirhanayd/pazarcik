<article class="review-item">
    <div class="review-item__head">
        <span class="review-item__author">{{ $order->reviewerName() }}</span>
        <x-ui.rating :average="$order->getAttribute('rating')" :total="1" :show-count="false"/>
        <time class="text-meta" datetime="{{ $order->getAttribute('reviewed_at')->toIso8601String() }}">{{ $order->getAttribute('reviewed_at')->isoFormat('D MMM') }}</time>
        <span class="spacer"></span>
        <a href="{{ route('business.orders.history', ['store' => $store, 'q' => $order->getAttribute('code')]) }}" class="text-link text-meta">{{ $order->getAttribute('code') }}</a>
    </div>
    @if(filled($order->getAttribute('review')))<p class="review-item__body">{{ $order->getAttribute('review') }}</p>@endif
</article>
