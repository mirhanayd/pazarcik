<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Store\Models\Store;
use Modules\Store\Support\Basket;
use Modules\Store\Support\BasketLine;
use Modules\Store\Support\Cart;

class CartController extends Controller
{
    public function __construct(private readonly Cart $cart) {}

    public function index(): View|RedirectResponse
    {
        $stores = Store::summariesByIds($this->cart->storeIds());

        if ($stores->count() === 1) {
            return redirect()->route('stores.checkout', $stores->first());
        }

        return view('store::cart', [
            'baskets' => $stores->map(fn (Store $store): Basket => Basket::price($store, $this->cart->lines((int) $store->getKey())))->values(),
        ]);
    }

    public function store(Request $request, Store $store): JsonResponse|RedirectResponse
    {
        abort_unless($store->isApproved(), 404);

        $line = BasketLine::make($request->validate(BasketLine::rules()));
        $problem = Basket::price($store, [$line])->lines[0]['problem'];

        if ($problem !== null) {
            throw ValidationException::withMessages(['cart' => [__('store::messages.problem_'.$problem)]]);
        }

        $this->cart->add((int) $store->getKey(), $line);

        return $this->respond($request, $store);
    }

    public function update(Request $request, Store $store, string $line): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.config('store.max_quantity')]]);
        $this->cart->setQuantity((int) $store->getKey(), $line, (int) $data['quantity']);

        return $this->respond($request, $store);
    }

    private function respond(Request $request, Store $store): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return back();
        }

        return response()->json([
            'count' => $this->cart->count(),
            'html' => view('store::partials.cart', [
                'store' => $store,
                'basket' => Basket::price($store, $this->cart->lines((int) $store->getKey())),
                'checkout' => $request->boolean('checkout'),
            ])->render(),
        ]);
    }
}
