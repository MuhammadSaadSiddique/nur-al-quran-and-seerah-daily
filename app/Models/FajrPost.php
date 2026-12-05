<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class FajrPost extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const ACTIVITIES = [
        'fajr' => 'I prayed Fajr',
        'quran' => 'I read Quran after Fajr',
        'dua' => 'I made dua at Fajr',
        'kindness' => 'I did something kind this morning',
    ];

    public const SOCIALS = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'youtube' => 'YouTube',
        'x' => 'X',
    ];

    public const SOCIAL_HOSTS = [
        'facebook' => ['facebook.com', 'fb.com', 'fb.watch'],
        'instagram' => ['instagram.com'],
        'tiktok' => ['tiktok.com'],
        'youtube' => ['youtube.com', 'youtu.be'],
        'x' => ['x.com', 'twitter.com'],
    ];

    protected $fillable = [
        'user_id',
        'activity_date',
        'activity',
        'story',
        'photo_path',
        'social_platform',
        'social_url',
        'status',
        'share_slug',
        'review_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public static function activityToday(): string
    {
        return now('Asia/Karachi')->toDateString();
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function activityLabel(): string
    {
        return self::ACTIVITIES[$this->activity] ?? 'Morning story';
    }

    public function socialLabel(): string
    {
        return self::SOCIALS[$this->social_platform] ?? 'social';
    }

    public static function cleanSocialUrl(string $platform, string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 500 || ! isset(self::SOCIAL_HOSTS[$platform])) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return null;
        }
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        $allowed = false;
        foreach (self::SOCIAL_HOSTS[$platform] as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                $allowed = true;
                break;
            }
        }
        if (! $allowed) {
            return null;
        }

        $path = $parts['path'] ?? '';
        $query = $parts['query'] ?? '';
        if (($path === '' || $path === '/') && $query === '') {
            return null;
        }

        $clean = 'https://'.$host.($path !== '' ? $path : '/');
        if ($query !== '') {
            $clean .= '?'.$query;
        }

        return strlen($clean) <= 500 ? $clean : null;
    }

    public function shareText(): string
    {
        $name = $this->child?->publicLabel() ?: 'A child';

        return $name.' is part of Kids of Fajr. '.$this->activityLabel().'. '.Str::limit($this->story, 140, '…');
    }

    public static function movementShareText(): string
    {
        return 'Kids of Fajr: children pray Fajr, tell one morning story, and invite other kids to join.';
    }

    public static function streakFor(int $userId): int
    {
        $dates = static::query()
            ->where('user_id', $userId)
            ->orderByDesc('activity_date')
            ->pluck('activity_date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->values();

        if ($dates->isEmpty()) {
            return 0;
        }

        $cursor = now('Asia/Karachi')->startOfDay();
        if ($dates[0] !== $cursor->toDateString()) {
            $cursor = $cursor->copy()->subDay();
            if ($dates[0] !== $cursor->toDateString()) {
                return 0;
            }
        }

        $streak = 0;
        foreach ($dates as $date) {
            if ($date !== $cursor->toDateString()) {
                break;
            }
            $streak++;
            $cursor = $cursor->copy()->subDay();
        }

        return $streak;
    }
}
