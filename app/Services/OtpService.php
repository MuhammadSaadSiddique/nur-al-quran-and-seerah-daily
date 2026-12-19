<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public static function issue(string $email, int $ttlMinutes = 15): string
    {
        $email = strtolower(trim($email));
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::where('email', $email)->delete();

        OtpCode::create([
            'email' => $email,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        return $otp;
    }

    /**
     * Issue an OTP and email it. Rolls back the DB record if mail fails.
     *
     * @throws \RuntimeException when the email cannot be delivered (non-local only)
     */
    public static function issueAndSend(string $email, int $ttlMinutes = 15): array
    {
        $email = strtolower(trim($email));
        $otp = self::issue($email, $ttlMinutes);

        try {
            Mail::to($email)->send(new OtpMail($otp, $ttlMinutes));
        } catch (\Throwable $e) {
            Log::error('Failed to send OTP email', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            // Local app/website testing: keep the code so OTP still works without SMTP.
            if (app()->isLocal()) {
                self::store($email, $otp, $ttlMinutes);
                Log::warning('LOCAL OTP (mail failed; use this code)', [
                    'email' => $email,
                    'otp' => $otp,
                ]);

                return ['otp' => $otp, 'delivered' => false];
            }

            throw new \RuntimeException('Unable to send verification email. Please try again later.', 0, $e);
        }

        self::store($email, $otp, $ttlMinutes);

        return ['otp' => $otp, 'delivered' => true];
    }

    /**
     * @param  bool  $consume  Delete matching codes after a hit. Login waits until the account exists, so a failed signup can retry the same code.
     */
    public static function verify(string $email, string $otp, bool $consume = true): bool
    {
        $email = strtolower(trim($email));
        $otp = self::normalize($otp);
        if (strlen($otp) !== 6) {
            return false;
        }

        $records = OtpCode::where('email', $email)->latest('id')->get();
        $matched = false;

        foreach ($records as $record) {
            if ($record->isExpired()) {
                $record->delete();
                continue;
            }

            if (self::matches(trim((string) $record->otp), $otp)) {
                $matched = true;
            }
        }

        if ($matched && $consume) {
            self::consume($email);
        }

        return $matched;
    }

    public static function consume(string $email): void
    {
        $email = strtolower(trim($email));
        OtpCode::where('email', $email)->delete();
        OtpRateLimiter::clearResendCooldown($email);
    }

    public static function normalize(string $otp): string
    {
        $otp = strtr(trim($otp), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        return preg_replace('/\D+/', '', $otp) ?? '';
    }

    private static function generate(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Keep the newest few codes so a second send does not invalidate
     * the email the person already has open.
     */
    private static function store(string $email, string $otp, int $ttlMinutes): void
    {
        OtpCode::where('email', $email)->where('expires_at', '<=', now())->delete();

        OtpCode::create([
            'email' => $email,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        $staleIds = OtpCode::where('email', $email)->orderByDesc('id')->pluck('id')->slice(3);
        if ($staleIds->isNotEmpty()) {
            OtpCode::whereIn('id', $staleIds->all())->delete();
        }
    }

    public static function matches(string $stored, string $otp): bool
    {
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon')) {
            return Hash::check($otp, $stored);
        }

        // Legacy plaintext OTPs (pre-hash migration); still expire via isExpired().
        return hash_equals($stored, $otp);
    }
}
