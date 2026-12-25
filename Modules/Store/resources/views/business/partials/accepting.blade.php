@if($store->isApproved())
    @php($accepting = (bool) $store->getAttribute('is_accepting_orders'))
    <form method="POST" action="{{ route('business.accepting', $store) }}">
        @csrf
        <input type="hidden" name="accepting" value="{{ $accepting ? 0 : 1 }}">
        <button type="submit" class="button {{ $accepting ? 'button--secondary' : 'button--primary' }}">{{ $accepting ? __('store::messages.pause_orders') : __('store::messages.resume_orders') }}</button>
    </form>
@endif
