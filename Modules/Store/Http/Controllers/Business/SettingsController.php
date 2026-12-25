<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Kktc\Support\KktcLocations;
use Modules\Store\Http\Requests\StoreDetailsRequest;
use Modules\Store\Models\Store;

class SettingsController extends Controller
{
    public function edit(Store $store): View
    {
        return view('store::business.settings', [
            'store' => $store,
            'categories' => Store::categoriesFor((string) $store->getAttribute('type')),
            'districts' => KktcLocations::adminDistrictOptions(),
        ]);
    }

    public function update(StoreDetailsRequest $request, Store $store): RedirectResponse
    {
        $store->updateDetails($request->details());
        $request->saveCover($store);

        return redirect()
            ->route($store->isDraft() ? 'business.show' : 'business.settings', $store)
            ->with('success', __('store::messages.store_saved'));
    }

    public function accepting(Request $request, Store $store): RedirectResponse
    {
        $store->setAcceptingOrders($request->boolean('accepting'));

        return back();
    }

    public function destroy(Store $store): RedirectResponse
    {
        $store->close();

        return redirect()->route('business.index')->with('success', __('store::messages.store_removed'));
    }
}
