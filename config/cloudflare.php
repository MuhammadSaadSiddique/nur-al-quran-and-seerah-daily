<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cloudflare
    |--------------------------------------------------------------------------
    |
    | The app trusts Cloudflare only when the TCP peer is a published edge
    | range. Turn the proxy on in the Cloudflare dashboard (orange cloud),
    | set SSL to Full (strict), and enable Security → Bots → Bot Fight Mode.
    | HTML is never stored at the edge. Static files send their own cache
    | headers from public/.htaccess.
    |
    */

    'enabled' => env('CLOUDFLARE_ENABLED', true),

    // Extra CIDRs treated as edges. Used by tests; leave empty in production.
    'extra_proxies' => [],

];
