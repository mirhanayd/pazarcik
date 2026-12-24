<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreSection;

class SectionController extends Controller
{
    public function store(Request $request, Store $store): RedirectResponse
    {
        StoreSection::addTo($store, $this->name($request));

        return back();
    }

    public function update(Request $request, Store $store, StoreSection $section): RedirectResponse
    {
        $section->rename($this->name($request));

        return back();
    }

    public function up(Store $store, StoreSection $section): RedirectResponse
    {
        $section->moveUp();

        return back();
    }

    public function destroy(Store $store, StoreSection $section): RedirectResponse
    {
        $section->remove();

        return back();
    }

    private function name(Request $request): string
    {
        return (string) $request->validate(['name' => ['required', 'string', 'max:80']])['name'];
    }
}
