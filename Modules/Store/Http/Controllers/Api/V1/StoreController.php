<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Modules\Store\Http\Resources\ProductResource;
use Modules\Store\Http\Resources\StoreResource;
use Modules\Store\Models\Store;
use Modules\Store\Support\Basket;
use Modules\Store\Support\BasketLine;

class StoreController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(Store::types())],
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:40'],
            'district_id' => ['nullable', 'integer'],
            'open' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $stores = Store::browse($data['type'], [
            'q' => $data['q'] ?? null,
            'category' => $data['category'] ?? null,
            'district' => $data['district_id'] ?? null,
            'open' => (bool) ($data['open'] ?? false),
        ], (int) ($data['per_page'] ?? 20));

        return response()->json([
            'data' => StoreResource::collection($stores->items())->resolve($request),
            'meta' => [
                'page' => $stores->currentPage(),
                'per_page' => $stores->perPage(),
                'total' => $stores->total(),
                'last_page' => $stores->lastPage(),
            ],
            'categories' => array_map(static fn (string $key): array => [
                'key' => $key,
                'name' => __('store::messages.category_'.$key),
            ], Store::categoriesFor($data['type'])),
        ]);
    }

    public function show(Request $request, Store $store): JsonResponse
    {
        abort_unless($store->isApproved(), 404);

        return response()->json([
            'data' => StoreResource::make($store)->resolve($request),
            'sections' => $store->menu()
                ->filter(static fn (array $section): bool => $section['products']->isNotEmpty())
                ->map(static fn (array $section): array => [
                    'id' => $section['id'],
                    'name' => $section['name'],
                    'products' => ProductResource::collection($section['products'])->resolve($request),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function quote(Request $request, Store $store): JsonResponse
    {
        abort_unless($store->isApproved(), 404);

        $data = $request->validate([
            'lines' => ['present', 'array', 'max:'.config('store.max_lines')],
            ...BasketLine::rules('lines.*.'),
        ]);
        $basket = Basket::price($store, array_map(BasketLine::make(...), array_values($data['lines'])));

        return response()->json([
            'lines' => array_map(static fn (array $line): array => [
                'product_id' => $line['product_id'],
                'name' => $line['name'],
                'choices_label' => implode(', ', array_column($line['choices'], 'name')),
                'quantity' => $line['quantity'],
                'note' => $line['note'],
                'total' => $line['total'] / 100,
                'problem' => $line['problem'] !== null ? __('store::messages.problem_'.$line['problem']) : null,
            ], $basket->lines),
            'subtotal' => $basket->subtotal / 100,
            'delivery_fee' => $basket->deliveryFee / 100,
            'total' => $basket->total() / 100,
            'total_minor' => $basket->total(),
            'missing_for_minimum' => $basket->missingForMinimum() / 100,
            'is_open' => $store->isOpen(),
            'is_ready' => $basket->isReady() && $store->isOpen(),
        ]);
    }
}
