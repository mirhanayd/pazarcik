<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Store\Http\Requests\OrderActionRequest;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;

class OrderController extends Controller
{
    public function index(Request $request, Store $store): View|JsonResponse
    {
        $data = ['store' => $store, 'orders' => StoreOrder::openForStore($store)];

        if (! $request->expectsJson()) {
            return view('store::merchant.orders', $data);
        }

        return response()->json([
            'html' => view('store::merchant.partials.board', $data)->render(),
            'waiting' => $data['orders']->filter(static fn (StoreOrder $order): bool => $order->isPending())->count(),
        ]);
    }

    public function history(Store $store): View
    {
        return view('store::merchant.history', ['store' => $store, 'orders' => StoreOrder::historyForStore($store)]);
    }

    public function update(OrderActionRequest $request, Store $store, StoreOrder $order): RedirectResponse|Response
    {
        $request->carryOut($order);

        return $request->expectsJson() ? response()->noContent() : back();
    }
}
