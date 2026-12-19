<?php

namespace App\Http\Middleware;

use App\Services\AppUpdateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSupportedMobileApp
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isExempt($request)) {
            return $next($request);
        }

        $updates = app(AppUpdateService::class);
        $versionCode = $updates->clientVersionCode($request);

        if (!$updates->shouldBlockApi($versionCode)) {
            return $next($request);
        }

        return response()->json(
            $updates->blockedPayload($versionCode, $updates->clientVersionName($request)),
            426
        );
    }

    private function isExempt(Request $request): bool
    {
        return $request->is('api/app-update')
            || $request->is('api/v1/app-update')
            || $request->is('api/upload-questions');
    }
}
