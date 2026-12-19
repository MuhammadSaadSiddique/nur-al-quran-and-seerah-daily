<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lecture extends Model
{
    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_DRAFT = 'draft';

    public const TOPICS = ['tafsir', 'seerah', 'motivation', 'dawah', 'education'];

    public const LANGUAGES = ['ur', 'en'];

    protected $fillable = [
        'lecture_speaker_id',
        'title',
        'slug',
        'description',
        'topic',
        'language',
        'youtube_url',
        'youtube_id',
        'channel_name',
        'surah_number',
        'verse_number',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'surah_number' => 'integer',
            'verse_number' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function speaker(): BelongsTo
    {
        return $this->belongsTo(LectureSpeaker::class, 'lecture_speaker_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeLinkedTo(Builder $query, ?int $surahNumber = null, ?int $verseNumber = null): Builder
    {
        $query->whereNotNull('surah_number');

        if ($surahNumber) {
            $query->where('surah_number', $surahNumber);
        }

        if ($verseNumber) {
            $query->where(function (Builder $verseQuery) use ($verseNumber) {
                $verseQuery->whereNull('verse_number')
                    ->orWhere('verse_number', $verseNumber);
            });
        }

        return $query;
    }

    public function scopeLabel(): ?string
    {
        if (! $this->surah_number) {
            return null;
        }

        if ($this->verse_number) {
            return 'Surah '.$this->surah_number.':'.$this->verse_number;
        }

        return 'Surah '.$this->surah_number.' (Full Surah)';
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function embedUrl(): string
    {
        return 'https://www.youtube.com/embed/'.$this->youtube_id;
    }

    public function thumbnailUrl(): string
    {
        return 'https://i.ytimg.com/vi/'.$this->youtube_id.'/hqdefault.jpg';
    }

    public function watchUrl(): string
    {
        return $this->youtube_url ?: 'https://www.youtube.com/watch?v='.$this->youtube_id;
    }

    public function topicLabel(): string
    {
        return match ($this->topic) {
            'tafsir' => 'Tafsir',
            'seerah' => 'Seerah',
            'motivation' => 'Motivation',
            'dawah' => 'Dawah',
            'education' => 'Education',
            default => ucfirst((string) $this->topic),
        };
    }

    public function languageLabel(): string
    {
        return $this->language === 'ur' ? 'Urdu' : 'English';
    }

    public static function youtubeIdFromUrl(string $url): ?string
    {
        $url = trim($url);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url) === 1) {
            return $url;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
