<?php

namespace App\Support;

use Illuminate\Http\Request;

class SeoCanonical
{
    /**
     * Build a self-referencing canonical URL that keeps only allowlisted query parameters
     * and omits page=1 so the first page always canonicalizes to the clean base URL.
     *
     * @param  array<int, string>  $allowedParams
     */
    public static function url(string $baseUrl, ?Request $request = null, array $allowedParams = ['page']): string
    {
        $request ??= request();
        $query = [];

        foreach ($allowedParams as $key) {
            if (! $request->filled($key)) {
                continue;
            }

            $value = $request->query($key);
            if ($key === 'page' && (int) $value <= 1) {
                continue;
            }

            $query[$key] = $value;
        }

        if ($query === []) {
            return $baseUrl;
        }

        return $baseUrl.'?'.http_build_query($query);
    }
}
