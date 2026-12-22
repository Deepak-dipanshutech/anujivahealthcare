<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps search engines away from the test site. It applies on the nestproproperty.com
 * subdomain (or wherever SITE_NOINDEX=true is set), and switches itself off on the real
 * domain, so going live needs no extra step.
 */
class NoIndexTestHost
{
    public static function applies(Request $request): bool
    {
        return filter_var(env('SITE_NOINDEX', false), FILTER_VALIDATE_BOOLEAN)
            || str_ends_with($request->getHost(), 'nestproproperty.com');
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (self::applies($request)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
