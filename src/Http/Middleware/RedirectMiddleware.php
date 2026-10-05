<?php

declare(strict_types=1);

namespace Heaventree\Seo\Http\Middleware;

use Closure;
use Heaventree\Seo\Models\Redirect;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the enabled redirect rules before routing. Registered as the
 * 'seo-redirects' route middleware alias by the service provider -- a
 * host app adds it to its own stack (global or a route group); the
 * package never injects itself automatically.
 *
 * GET/HEAD only, same as the first real migration's version: a redirect
 * rule firing on a POST would silently eat form submissions.
 */
class RedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = Redirect::normalise($request->getPathInfo());

        $rule = Redirect::where('from_path', $path)->where('enabled', true)->first();
        if (! $rule) {
            return $next($request);
        }

        return redirect()->away($rule->to_url, $rule->status_code ?? 301);
    }
}
