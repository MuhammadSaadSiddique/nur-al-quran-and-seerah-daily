<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cloudflare may cache static files. It must not cache HTML, and a signed-in
 * page must not be stored by the browser either.
 */
class CloudflareCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $type = strtolower((string) $response->headers->get('Content-Type'));
        if (! str_contains($type, 'text/html')) {
            return $response;
        }

        $response->headers->set('CDN-Cache-Control', 'no-store');

        if ($request->user()) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
