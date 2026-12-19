<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    public const KIND_PDF = 'pdf';

    public const KIND_WEB = 'web';

    protected $fillable = [
        'title',
        'author',
        'authors',
        'description',
        'cover_path',
        'total_pages',
        'published_year',
        'rights_basis',
        'rights_note',
        'source_url',
        'source_kind',
        'is_active',
        'added_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'authors' => 'array',
            'total_pages' => 'integer',
            'published_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function authorNames(): array
    {
        $stored = array_values(array_filter(array_map(
            fn ($name) => trim((string) $name),
            $this->authors ?? []
        )));
        if ($stored !== []) {
            return $stored;
        }

        $fallback = trim((string) $this->author);

        return $fallback === '' ? [] : [$fallback];
    }

    public function authorLabel(): string
    {
        return implode(', ', $this->authorNames());
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_path) {
            return null;
        }

        return Storage::disk('public')->url($this->cover_path);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by_user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(BookMembership::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(BookNote::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(BookReview::class);
    }

    public function urlReports(): HasMany
    {
        return $this->hasMany(BookUrlReport::class);
    }

    public function opensInApp(): bool
    {
        return $this->source_kind === self::KIND_PDF;
    }
}
