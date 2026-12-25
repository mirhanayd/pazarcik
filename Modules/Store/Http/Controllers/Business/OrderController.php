<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Business;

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

        return $request->expectsJson()
            ? response()->json(['html' => view('store::business.partials.board', $data)->render()])
            : view('store::business.orders', $data);
    }

    public function history(Request $request, Store $store): View
    {
        $term = trim($request->string('q')->toString());

        return view('store::business.history', [
            'store' => $store,
            'term' => $term,
            'orders' => StoreOrder::historyForStore($store, $term),
        ]);
    }

    public function update(OrderActionRequest $request, Store $store, StoreOrder $order): RedirectResponse|Response
    {
        $request->carryOut($order);

        return $request->expectsJson() ? response()->noContent() : back();
    }
}
