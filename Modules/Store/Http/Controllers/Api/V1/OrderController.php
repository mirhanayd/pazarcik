<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Store\Http\Requests\CheckoutRequest;
use Modules\Store\Http\Resources\OrderResource;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\User\App\Models\Profile;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = StoreOrder::paginateForCustomer((int) $request->user()->getKey());

        return response()->json([
            'data' => OrderResource::collection($orders->items())->resolve($request),
            'meta' => [
                'page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }

    public function defaults(Request $request): JsonResponse
    {
        $user = $request->user();
        $last = StoreOrder::lastPlacedBy((int) $user->getKey());

        return response()->json([
            'name' => $last?->getAttribute('customer_name') ?? $user->getAttribute('name'),
            'phone' => $last?->getAttribute('customer_phone') ?? Profile::phoneForUser($user),
            'district_id' => $last?->getAttribute('district_id'),
            'address' => $last?->getAttribute('address'),
        ]);
    }

    public function store(CheckoutRequest $request, Store $store): JsonResponse
    {
        $order = StoreOrder::place($store, (int) $request->user()->getKey(), $request->details(), $request->lines());

        return $this->respond($request, $order, 201);
    }

    public function show(Request $request, StoreOrder $order): JsonResponse
    {
        return $this->respond($request, $this->own($request, $order));
    }

    public function cancel(Request $request, StoreOrder $order): JsonResponse
    {
        $this->own($request, $order)->cancel(StoreOrder::ACTOR_CUSTOMER);

        return $this->respond($request, $order);
    }

    public function review(Request $request, StoreOrder $order): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:500'],
        ]);
        $this->own($request, $order)->addReview((int) $data['rating'], $data['review'] ?? null);

        return $this->respond($request, $order);
    }

    private function own(Request $request, StoreOrder $order): StoreOrder
    {
        abort_unless($order->isPlacedBy((int) $request->user()->getKey()), 404);

        return $order;
    }

    private function respond(Request $request, StoreOrder $order, int $status = 200): JsonResponse
    {
        return response()->json(['data' => OrderResource::make($order->loadMissing(['store.media', 'items']))->resolve($request)], $status);
    }
}
