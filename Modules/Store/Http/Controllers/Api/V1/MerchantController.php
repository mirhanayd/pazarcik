<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Store\Http\Requests\OrderActionRequest;
use Modules\Store\Http\Resources\OrderResource;
use Modules\Store\Http\Resources\ProductResource;
use Modules\Store\Http\Resources\StoreResource;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreProduct;

class MerchantController extends Controller
{
    public function stores(Request $request): JsonResponse
    {
        return response()->json([
            'data' => Store::ownedByUser((int) $request->user()->getKey())
                ->map(fn (Store $store): array => $this->storePayload($request, $store))
                ->all(),
            'panel_url' => route('panel.stores.index'),
        ]);
    }

    public function accepting(Request $request, Store $store): JsonResponse
    {
        $data = $request->validate(['accepting' => ['required', 'boolean']]);
        $store->setAcceptingOrders((bool) $data['accepting']);

        return response()->json(['data' => $this->storePayload($request, $store)]);
    }

    public function orders(Request $request, Store $store): JsonResponse
    {
        $orders = $request->string('box')->toString() === 'history'
            ? StoreOrder::historyForStore($store)->getCollection()
            : StoreOrder::openForStore($store);

        return response()->json([
            'data' => OrderResource::collection($orders->each->setRelation('store', $store->loadMissing('media')))->resolve($request),
            'minutes' => config('store.preparation_minutes'),
            'reasons' => array_map(static fn (string $key): array => [
                'key' => $key,
                'name' => __('store::messages.reason_'.$key),
            ], OrderActionRequest::REASONS),
        ]);
    }

    public function updateOrder(OrderActionRequest $request, Store $store, StoreOrder $order): JsonResponse
    {
        $request->carryOut($order);

        return response()->json(['data' => OrderResource::make($order->load(['store.media', 'items']))->resolve($request)]);
    }

    public function products(Request $request, Store $store): JsonResponse
    {
        return response()->json(['data' => ProductResource::collection($store->products()->with('media')->get())->resolve($request)]);
    }

    public function availability(Request $request, Store $store, StoreProduct $product): JsonResponse
    {
        $data = $request->validate(['available' => ['required', 'boolean']]);
        $product->setAvailable((bool) $data['available']);

        return response()->json(['data' => ProductResource::make($product)->resolve($request)]);
    }

    private function storePayload(Request $request, Store $store): array
    {
        return [
            ...StoreResource::make($store)->resolve($request),
            'status' => (string) $store->getAttribute('status'),
            'status_label' => __('store::messages.store_status_'.$store->getAttribute('status')),
            'is_accepting_orders' => (bool) $store->getAttribute('is_accepting_orders'),
            'waiting_orders' => $store->orders()->waiting()->count(),
        ];
    }
}
