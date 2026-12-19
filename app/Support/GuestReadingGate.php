<?php

namespace App\Support;

use App\Models\User;
use App\Services\MobileApiAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GuestReadingGate
{
    public static function userFromApiRequest(?Request $request = null): ?User
    {
        if ($request) {
            $user = $request->user() ?: $request->user('sanctum') ?: Auth::guard('sanctum')->user();
            if ($user instanceof User) {
                return $user;
            }
        }

        return MobileApiAuthService::userFromRequest();
    }

    public static function canReadFull(?User $user): bool
    {
        return $user !== null;
    }

    public static function previewText(?string $text, int $limit = 220): string
    {
        return Str::limit(strip_tags((string) $text), $limit);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    public static function previewInsightEvent(array $event, bool $fullReading): array
    {
        if ($fullReading) {
            $event['requires_login'] = false;

            return $event;
        }

        $event['description'] = self::previewText((string) ($event['description'] ?? ''));
        $event['question_id'] = '';
        $event['question_text'] = '';
        $event['options'] = [];
        $event['correct_answer_index'] = -1;
        $event['explanation'] = '';
        $event['requires_login'] = true;

        return $event;
    }
}
