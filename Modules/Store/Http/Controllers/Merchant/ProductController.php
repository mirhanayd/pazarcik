<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Store\Http\Requests\ProductRequest;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreProduct;

class ProductController extends Controller
{
    public function index(Store $store): View
    {
        return view('store::merchant.products', ['store' => $store, 'menu' => $store->menu()]);
    }

    public function create(Request $request, Store $store): View
    {
        return $this->form($store, new StoreProduct([
            'store_section_id' => $request->integer('section') ?: null,
            'is_available' => true,
            'options' => [],
        ]));
    }

    public function store(ProductRequest $request, Store $store): RedirectResponse
    {
        $product = StoreProduct::publish($store, $request->validated());
        $request->savePhoto($product);

        return redirect()
            ->route('panel.stores.products.index', $store)
            ->with('success', __('store::messages.product_saved'));
    }

    public function edit(Store $store, StoreProduct $product): View
    {
        return $this->form($store, $product);
    }

    public function update(ProductRequest $request, Store $store, StoreProduct $product): RedirectResponse
    {
        $product->revise($request->validated());
        $request->savePhoto($product);

        return redirect()
            ->route('panel.stores.products.index', $store)
            ->with('success', __('store::messages.product_saved'));
    }

    public function destroy(Store $store, StoreProduct $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('panel.stores.products.index', $store)
            ->with('success', __('store::messages.product_removed'));
    }

    public function availability(Request $request, Store $store, StoreProduct $product): RedirectResponse
    {
        $product->setAvailable($request->boolean('available'));

        return back();
    }

    private function form(Store $store, StoreProduct $product): View
    {
        return view('store::merchant.product-form', [
            'store' => $store,
            'product' => $product,
            'sections' => $store->sections()->get(),
        ]);
    }
}
