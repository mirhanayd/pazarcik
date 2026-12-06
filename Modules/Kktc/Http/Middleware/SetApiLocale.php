<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mobil uygulamanın Accept-Language başlığına göre dili seçer (tr varsayılan, en desteklenir).
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->getPreferredLanguage(['tr', 'en']) ?? 'tr';
        app()->setLocale($locale);

        return $next($request);
    }
}
