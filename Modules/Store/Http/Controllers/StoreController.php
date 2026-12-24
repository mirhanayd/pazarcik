<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Kktc\Support\KktcLocations;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Support\Basket;
use Modules\Store\Support\Cart;
use Modules\Store\Support\DeliveryPlace;

class StoreController extends Controller
{
    public function restaurants(Request $request): View
    {
        return $this->browse($request, Store::TYPE_RESTAURANT);
    }

    public function markets(Request $request): View
    {
        return $this->browse($request, Store::TYPE_MARKET);
    }

    public function show(Request $request, Store $store, Cart $cart): View
    {
        abort_unless($store->isApproved() || $store->isOwnedBy($request->user()?->getAuthIdentifier()), 404);

        return view('store::show', [
            'store' => $store,
            'menu' => $store->menu()->filter(static fn (array $section): bool => $section['products']->isNotEmpty())->values(),
            'basket' => Basket::price($store, $cart->lines((int) $store->getKey())),
            'reviews' => StoreOrder::reviewsForStore($store),
            'districtId' => DeliveryPlace::current($request),
        ]);
    }

    private function browse(Request $request, string $type): View
    {
        $categories = Store::categoriesFor($type);
        $category = $request->string('category')->toString();
        $filters = [
            'q' => trim($request->string('q')->toString()),
            'category' => in_array($category, $categories, true) ? $category : null,
            'district' => DeliveryPlace::remember($request),
            'open' => $request->boolean('open'),
        ];

        return view('store::index', [
            'type' => $type,
            'routeName' => $type === Store::TYPE_MARKET ? 'stores.markets' : 'stores.restaurants',
            'categories' => $categories,
            'filters' => $filters,
            'districts' => KktcLocations::adminDistrictOptions(),
            'stores' => Store::browse($type, $filters),
        ]);
    }
}
