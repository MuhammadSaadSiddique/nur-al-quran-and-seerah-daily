<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LectureSpeaker extends Model
{
    public const LANGUAGE_URDU = 'ur';

    public const LANGUAGE_ENGLISH = 'en';

    public const LANGUAGE_BOTH = 'both';

    public const ROLE_SCHOLAR = 'scholar';

    public const ROLE_MOTIVATIONAL = 'motivational';

    protected $fillable = [
        'name',
        'slug',
        'bio',
        'language',
        'role',
        'official_channel_url',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(Lecture::class);
    }

    public function publishedLectures(): HasMany
    {
        return $this->lectures()->published()->orderBy('sort_order')->orderBy('title');
    }

    public function languageLabel(): string
    {
        return match ($this->language) {
            self::LANGUAGE_URDU => 'Urdu',
            self::LANGUAGE_BOTH => 'Urdu and English',
            default => 'English',
        };
    }
}
