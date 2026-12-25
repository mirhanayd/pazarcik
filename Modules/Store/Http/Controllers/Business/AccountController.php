<?php

declare(strict_types=1);

namespace Modules\Store\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Kktc\Support\KktcLocations;
use Modules\Store\Http\Requests\BusinessAccountRequest;
use Modules\Store\Models\Store;
use Modules\User\App\Models\Profile;
use Modules\User\App\Support\AuthProviderCatalog;

class AccountController extends Controller
{
    public function __construct(private readonly AuthProviderCatalog $providers) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $stores = $user === null ? collect() : Store::ownedByUser((int) $user->getKey());

        return match ($stores->count()) {
            0 => view('store::business.welcome'),
            1 => redirect()->route('business.show', $stores->first()),
            default => view('store::business.index', ['stores' => $stores]),
        };
    }

    public function login(Request $request): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('business.index');
        }

        $home = route('business.index', absolute: false);
        $intended = (string) parse_url((string) $request->session()->get('url.intended'), PHP_URL_PATH);
        $target = str_starts_with($intended, $home.'/') ? $intended : $home;

        return view('store::business.login', [
            'redirectTo' => $target,
            'socialProviders' => $this->providers->enabled('login', $target),
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->string('type')->toString();
        $type = in_array($type, Store::types(), true) ? $type : Store::TYPE_RESTAURANT;

        return view('store::business.register', [
            'type' => $type,
            'phone' => $request->user() === null ? null : Profile::phoneForUser($request->user()),
            'districts' => KktcLocations::adminDistrictOptions(),
            'socialProviders' => $request->user() === null
                ? $this->providers->enabled('register', route('business.register', ['type' => $type], absolute: false))
                : collect(),
        ]);
    }

    public function store(BusinessAccountRequest $request): RedirectResponse
    {
        return redirect()->route('business.show', $request->openStore());
    }
}
