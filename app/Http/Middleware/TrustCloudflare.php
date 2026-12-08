<?php

namespace App\Http\Middleware;

use App\Support\CloudflareIps;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When the connection comes from a Cloudflare edge, trust that edge and
 * replace any client-supplied forwarded headers with Cloudflare's own.
 */
class TrustCloudflare
{
    public function handle(Request $request, Closure $next): Response
    {
        if (CloudflareIps::isEdge($request)) {
            $client = trim((string) $request->headers->get('CF-Connecting-IP'));
            if (filter_var($client, FILTER_VALIDATE_IP)) {
                $request->headers->set('X-Forwarded-For', $client);
                $request->headers->set('X-Forwarded-Proto', $this->scheme($request));

                Request::setTrustedProxies(
                    [(string) $request->server->get('REMOTE_ADDR')],
                    Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO
                    | Request::HEADER_X_FORWARDED_PREFIX
                );
            }
        }

        return $next($request);
    }

    private function scheme(Request $request): string
    {
        $proto = strtolower(trim((string) $request->headers->get('X-Forwarded-Proto')));
        if ($proto === 'https' || $proto === 'http') {
            return $proto;
        }

        $visitor = (string) $request->headers->get('CF-Visitor');
        if (str_contains($visitor, 'https')) {
            return 'https';
        }

        return $request->isSecure() ? 'https' : 'http';
    }
}
