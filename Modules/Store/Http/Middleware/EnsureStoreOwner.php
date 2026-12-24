<?php

declare(strict_types=1);

namespace Modules\Store\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Store\Models\Store;
use Symfony\Component\HttpFoundation\Response;

final class EnsureStoreOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->route('store');

        abort_unless($store instanceof Store && $store->isOwnedBy((int) $request->user()?->getKey()), 404);

        return $next($request);
    }
}
