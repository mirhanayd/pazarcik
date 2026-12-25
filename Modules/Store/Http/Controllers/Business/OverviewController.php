<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreProduct;
use Modules\Store\Support\BusinessNavigation;
use Modules\Store\Support\SalesReport;

class OverviewController extends Controller
{
    public function show(Request $request, Store $store): View|JsonResponse
    {
        $data = ['store' => $store->withCurrentCounts(), 'report' => SalesReport::for($store, $request->integer('days'))];

        return $request->expectsJson()
            ? response()->json(['html' => view('store::business.partials.today', $data)->render()])
            : view('store::business.overview', [
                ...$data,
                'steps' => $store->setupSteps(),
                'shortages' => StoreProduct::runningOut($store),
                'reviews' => StoreOrder::reviewsForStore($store, 3),
            ]);
    }

    public function navigation(Request $request, Store $store): JsonResponse
    {
        $navigation = BusinessNavigation::for($store, $request->string('section')->toString());

        return response()->json([
            'html' => view('store::business.partials.navigation', ['navigation' => $navigation])->render(),
            'waiting' => $navigation->waiting(),
        ]);
    }

    public function submit(Store $store): RedirectResponse
    {
        $store->submit();

        return redirect()->route('business.show', $store)->with('success', __('store::messages.application_received'));
    }

    public function reviews(Store $store): View
    {
        return view('store::business.reviews', ['store' => $store, 'orders' => StoreOrder::ratingsForStore($store)]);
    }
}
