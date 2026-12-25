<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Api\V1;

use App\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Modules\Store\Http\Requests\BusinessAccountRequest;
use Modules\Store\Http\Requests\OrderActionRequest;
use Modules\Store\Http\Requests\StockRequest;
use Modules\Store\Http\Resources\OrderResource;
use Modules\Store\Http\Resources\OverviewResource;
use Modules\Store\Http\Resources\OwnedStoreResource;
use Modules\Store\Http\Resources\ProductResource;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreProduct;
use Modules\Store\Support\SalesReport;

class BusinessController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $stores = Store::ownedByUser((int) $request->user()->getKey());

        return response()->json(['data' => OwnedStoreResource::collection($stores)->resolve($request)]);
    }

    public function store(BusinessAccountRequest $request): JsonResponse
    {
        return $this->respond($request, $request->openStore(), 201);
    }

    public function overview(Request $request, Store $store): JsonResponse
    {
        return response()->json(['data' => OverviewResource::make(SalesReport::for($store, $request->integer('days')))->resolve($request)]);
    }

    public function submit(Request $request, Store $store): JsonResponse
    {
        $store->submit();

        return $this->respond($request, $store);
    }

    public function accepting(Request $request, Store $store): JsonResponse
    {
        $data = $request->validate(['accepting' => ['required', 'boolean']]);
        $store->setAcceptingOrders((bool) $data['accepting']);

        return $this->respond($request, $store);
    }

    public function orders(Request $request, Store $store): JsonResponse
    {
        if ($request->string('box')->toString() === 'history') {
            $history = StoreOrder::historyForStore($store, trim($request->string('q')->toString()));

            return response()->json([
                ...$this->orderList($request, $store, $history->getCollection()),
                'meta' => PageMeta::of($history),
            ]);
        }

        return response()->json($this->orderList($request, $store, StoreOrder::openForStore($store)));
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

    public function stock(StockRequest $request, Store $store, StoreProduct $product): JsonResponse
    {
        $product->setStock($request->stock());

        return response()->json(['data' => ProductResource::make($product)->resolve($request)]);
    }

    private function orderList(Request $request, Store $store, Collection $orders): array
    {
        return [
            'data' => OrderResource::collection($orders->each->setRelation('store', $store->loadMissing('media')))->resolve($request),
            'minutes' => config('store.preparation_minutes'),
            'reasons' => array_map(static fn (string $key): array => [
                'key' => $key,
                'name' => __('store::messages.reason_'.$key),
            ], OrderActionRequest::REASONS),
        ];
    }

    private function respond(Request $request, Store $store, int $status = 200): JsonResponse
    {
        return response()->json(['data' => OwnedStoreResource::make($store->withCurrentCounts())->resolve($request)], $status);
    }
}
