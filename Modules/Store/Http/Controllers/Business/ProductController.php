<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Business;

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
        return view('store::business.products', ['store' => $store, 'menu' => $store->menu()]);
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
            ->route('business.products.index', $store)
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
            ->route('business.products.index', $store)
            ->with('success', __('store::messages.product_saved'));
    }

    public function destroy(Store $store, StoreProduct $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('business.products.index', $store)
            ->with('success', __('store::messages.product_removed'));
    }

    public function availability(Request $request, Store $store, StoreProduct $product): RedirectResponse
    {
        $product->setAvailable($request->boolean('available'));

        return back();
    }

    public function stock(Request $request, Store $store, StoreProduct $product): RedirectResponse
    {
        $stock = $request->validate(['stock' => ['nullable', 'integer', 'min:0', 'max:999999']])['stock'] ?? null;
        $product->setStock($stock === null ? null : (int) $stock);

        return back()->with('success', __('store::messages.stock_saved', ['name' => $product->getAttribute('name')]));
    }

    private function form(Store $store, StoreProduct $product): View
    {
        return view('store::business.product-form', [
            'store' => $store,
            'product' => $product,
            'sections' => $store->sections()->get(),
        ]);
    }
}
