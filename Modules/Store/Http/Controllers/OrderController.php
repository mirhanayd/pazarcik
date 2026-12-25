<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Support\BasketLine;
use Modules\Store\Support\Cart;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('store::orders.index', ['orders' => StoreOrder::paginateForCustomer((int) $request->user()->getKey())]);
    }

    public function show(Request $request, StoreOrder $order): View|JsonResponse
    {
        $this->ensureCustomer($request, $order);
        $data = ['order' => $order->load(['items', 'store.media'])];

        return $request->expectsJson()
            ? response()->json(['html' => view('store::orders.partials.status', $data)->render(), 'done' => ! $order->isOpen()])
            : view('store::orders.show', $data);
    }

    public function cancel(Request $request, StoreOrder $order): RedirectResponse
    {
        $this->ensureCustomer($request, $order);
        $order->cancel(StoreOrder::ACTOR_CUSTOMER);

        return back()->with('success', __('store::messages.order_cancelled'));
    }

    public function review(Request $request, StoreOrder $order): RedirectResponse
    {
        $this->ensureCustomer($request, $order);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:500'],
        ]);
        $order->addReview((int) $data['rating'], $data['review'] ?? null);

        return back()->with('success', __('store::messages.review_saved'));
    }

    public function reorder(Request $request, StoreOrder $order, Cart $cart): RedirectResponse
    {
        $this->ensureCustomer($request, $order);
        $store = $order->store;
        abort_if($store->trashed() || ! $store->isApproved(), 404);

        $lines = collect($order->toBasketLines())->keyBy(static fn (array $line): string => BasketLine::key($line))->all();
        $cart->replace((int) $store->getKey(), $lines);

        return redirect()->route('stores.checkout', $store);
    }

    private function ensureCustomer(Request $request, StoreOrder $order): void
    {
        abort_unless($order->isPlacedBy((int) $request->user()->getKey()), 404);
    }
}
