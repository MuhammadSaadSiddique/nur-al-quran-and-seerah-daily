<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

/**
 * Published Cloudflare edge ranges, plus any extras from config.
 * A spoofed CF-Connecting-IP header is ignored unless the socket peer is one of these.
 */
final class CloudflareIps
{
    /** @var list<string>|null */
    private static ?array $published = null;

    /** Ranges bundled so the first request works before the daily refresh. */
    private const FALLBACK = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];

    public static function isEdge(Request $request): bool
    {
        if (! config('cloudflare.enabled', true)) {
            return false;
        }

        return self::contains((string) $request->server->get('REMOTE_ADDR'));
    }

    public static function contains(string $ip): bool
    {
        $ip = trim($ip);
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        return IpUtils::checkIp($ip, self::ranges());
    }

    /**
     * Replace the cached range list from Cloudflare's published files.
     * Keeps the previous list when the download is incomplete.
     */
    public static function refresh(): bool
    {
        try {
            $v4 = Http::timeout(5)->get('https://www.cloudflare.com/ips-v4')->throw()->body();
            $v6 = Http::timeout(5)->get('https://www.cloudflare.com/ips-v6')->throw()->body();
            $ranges = self::parse($v4."\n".$v6);
            if (count($ranges) < 10) {
                return false;
            }

            Storage::disk('local')->put('cloudflare-ips.json', json_encode(array_values($ranges)));
            self::$published = null;

            return true;
        } catch (Throwable $e) {
            Log::warning('Cloudflare IP refresh failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /** @return list<string> */
    private static function ranges(): array
    {
        $extra = config('cloudflare.extra_proxies', []);

        return array_values(array_filter(array_merge(
            is_array($extra) ? $extra : [],
            self::published(),
        )));
    }

    /** @return list<string> */
    private static function published(): array
    {
        if (self::$published !== null) {
            return self::$published;
        }

        $path = 'cloudflare-ips.json';
        if (Storage::disk('local')->exists($path)) {
            $decoded = json_decode((string) Storage::disk('local')->get($path), true);
            if (is_array($decoded) && count($decoded) >= 10) {
                return self::$published = array_values(array_filter($decoded, 'is_string'));
            }
        }

        return self::$published = self::FALLBACK;
    }

    /** @return list<string> */
    private static function parse(string $body): array
    {
        $ranges = [];
        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '' && str_contains($line, '/')) {
                $ranges[] = $line;
            }
        }

        return $ranges;
    }
}
