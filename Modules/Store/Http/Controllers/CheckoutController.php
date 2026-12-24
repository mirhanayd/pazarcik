<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Store\Http\Requests\CheckoutRequest;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Support\Basket;
use Modules\Store\Support\Cart;
use Modules\Store\Support\DeliveryPlace;
use Modules\User\App\Models\Profile;

class CheckoutController extends Controller
{
    public function __construct(private readonly Cart $cart) {}

    public function create(Request $request, Store $store): View|RedirectResponse
    {
        abort_unless($store->isApproved(), 404);
        $lines = $this->cart->lines((int) $store->getKey());

        if ($lines === []) {
            return redirect()->route('stores.show', $store);
        }

        $user = $request->user();
        $last = StoreOrder::lastPlacedBy((int) $user->getKey());
        $districtId = DeliveryPlace::current($request);

        return view('store::checkout', [
            'store' => $store,
            'basket' => Basket::price($store, $lines),
            'requestKey' => (string) Str::uuid(),
            'districts' => $store->deliveryDistrictOptions(),
            'prefill' => [
                'name' => $last?->getAttribute('customer_name') ?? $user->getAttribute('name'),
                'phone' => $last?->getAttribute('customer_phone') ?? Profile::phoneForUser($user),
                'district_id' => $districtId,
                'address' => $last !== null && (int) $last->getAttribute('district_id') === $districtId ? $last->getAttribute('address') : null,
                'payment_method' => $store->paymentMethods()[0] ?? null,
            ],
        ]);
    }

    public function store(CheckoutRequest $request, Store $store): RedirectResponse
    {
        $user = $request->user();
        $order = StoreOrder::place($store, (int) $user->getKey(), $request->details(), $this->cart->lines((int) $store->getKey()));
        $this->cart->clear((int) $store->getKey());

        if (blank(Profile::phoneForUser($user))) {
            Profile::rememberPhone($user, $order->getAttribute('customer_phone'));
        }

        return redirect()->route('panel.orders.show', $order)->with('success', __('store::messages.order_sent'));
    }
}
