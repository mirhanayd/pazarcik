<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Kktc\Support\KktcLocations;
use Modules\Store\Http\Requests\StoreDetailsRequest;
use Modules\Store\Models\Store;
use Modules\Store\Support\OpeningHours;
use Modules\User\App\Models\Profile;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        return view('store::merchant.stores', ['stores' => Store::ownedByUser((int) $request->user()->getKey())]);
    }

    public function create(Request $request): View
    {
        $type = $request->string('type')->toString();
        $type = in_array($type, Store::types(), true) ? $type : Store::TYPE_RESTAURANT;

        return $this->form(new Store([
            'type' => $type,
            'phone' => Profile::phoneForUser($request->user()),
            'opening_hours' => OpeningHours::everyDay('10:00', '22:00')->toArray(),
            'delivery_minutes' => 40,
            'minimum_order' => 0,
            'delivery_fee' => 0,
            'accepts_cash' => true,
            'accepts_card' => false,
        ]));
    }

    public function store(StoreDetailsRequest $request): RedirectResponse
    {
        $store = Store::apply((int) $request->user()->getKey(), $request->details());
        $request->saveCover($store);

        return redirect()->route('panel.stores.products.index', $store)->with('success', __('store::messages.application_received'));
    }

    public function edit(Store $store): View
    {
        return $this->form($store);
    }

    public function update(StoreDetailsRequest $request, Store $store): RedirectResponse
    {
        $store->updateDetails($request->details());
        $request->saveCover($store);

        return back()->with('success', __('store::messages.store_saved'));
    }

    public function destroy(Store $store): RedirectResponse
    {
        $store->close();

        return redirect()->route('panel.stores.index')->with('success', __('store::messages.store_removed'));
    }

    public function accepting(Request $request, Store $store): RedirectResponse
    {
        $store->setAcceptingOrders($request->boolean('accepting'));

        return back();
    }

    private function form(Store $store): View
    {
        return view('store::merchant.store-form', [
            'store' => $store,
            'categories' => Store::categoriesFor((string) $store->getAttribute('type')),
            'districts' => KktcLocations::adminDistrictOptions(),
        ]);
    }
}
