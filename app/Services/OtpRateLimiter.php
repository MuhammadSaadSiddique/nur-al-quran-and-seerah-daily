<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class OtpRateLimiter
{
    public const RESEND_COOLDOWN_SECONDS = 60;

    public static function tooManyRequests(string $email, string $action = 'request'): bool
    {
        $email = strtolower(trim($email));
        $ip = request()->ip() ?: 'unknown';

        if ($action === 'request') {
            $emailKey = "otp:request:email:{$email}";
            $ipKey = "otp:request:ip:{$ip}";
            $emailLimit = 5;
            $ipLimit = 20;
            $decay = 3600;
        } else {
            $emailKey = "otp:verify:email:{$email}";
            $ipKey = "otp:verify:ip:{$ip}";
            $emailLimit = 10;
            $ipLimit = 40;
            $decay = 900;
        }

        $emailCount = (int) Cache::get($emailKey, 0);
        $ipCount = (int) Cache::get($ipKey, 0);

        return $emailCount >= $emailLimit || $ipCount >= $ipLimit;
    }

    public static function hit(string $email, string $action = 'request'): void
    {
        $email = strtolower(trim($email));
        $ip = request()->ip() ?: 'unknown';

        if ($action === 'request') {
            $emailKey = "otp:request:email:{$email}";
            $ipKey = "otp:request:ip:{$ip}";
            $decay = 3600;
        } else {
            $emailKey = "otp:verify:email:{$email}";
            $ipKey = "otp:verify:ip:{$ip}";
            $decay = 900;
        }

        if (!Cache::has($emailKey)) {
            Cache::put($emailKey, 1, $decay);
        } else {
            Cache::increment($emailKey);
        }

        if (!Cache::has($ipKey)) {
            Cache::put($ipKey, 1, $decay);
        } else {
            Cache::increment($ipKey);
        }
    }

    public static function clearVerifyAttempts(string $email): void
    {
        $email = strtolower(trim($email));
        Cache::forget("otp:verify:email:{$email}");
    }

    public static function startResendCooldown(string $email, int $seconds = self::RESEND_COOLDOWN_SECONDS): void
    {
        $email = strtolower(trim($email));
        $expiresAt = now()->timestamp + max(1, $seconds);
        Cache::put("otp:resend_cooldown:{$email}", $expiresAt, max(1, $seconds));
    }

    public static function resendCooldownRemaining(string $email): int
    {
        $email = strtolower(trim($email));
        $expiresAt = Cache::get("otp:resend_cooldown:{$email}");
        if (! is_numeric($expiresAt)) {
            return 0;
        }

        return max(0, (int) $expiresAt - now()->timestamp);
    }

    public static function clearResendCooldown(string $email): void
    {
        $email = strtolower(trim($email));
        Cache::forget("otp:resend_cooldown:{$email}");
    }
}
