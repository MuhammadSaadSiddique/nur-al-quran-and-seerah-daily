<?php

namespace App\Support;

/**
 * Hosting and cloud networks that show up as one-hit "visitors"
 * (Ashburn, Santa Clara, Frankfurt, and similar). A home ISP does not match.
 */
final class HostingNetwork
{
    private const PATTERN = '/amazonaws|amazon\.com|amazon technologies|googleusercontent|google llc|google cloud'
        .'|cloudapp\.net|digitalocean|linode|hetzner|ovh\b|contabo|choopa|vultr|constant company'
        .'|m247|datacamp|alibaba|alicloud|tencent|oracle cloud|leaseweb|scaleway|hivelocity'
        .'|microsoft corporation|\bazure\b|cdn77|g-core|gcore|zenlayer|colocrossing|colo crossing'
        .'|quadranet|serverius|wholesale internet|hostwinds|interserver|sharktech|huawei cloud'
        .'|ucloud|psychz|servermania|buyvm|frantech|ramnode|online s\.a\.s/i';

    public static function matches(?string ...$fields): bool
    {
        $text = trim(implode(' ', array_filter($fields, fn ($value) => is_string($value) && trim($value) !== '')));

        return $text !== '' && preg_match(self::PATTERN, $text) === 1;
    }
}
