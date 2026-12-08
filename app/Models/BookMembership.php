<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookMembership extends Model
{
    public const STATUS_READING = 'reading';

    public const STATUS_AWAITING_REVIEW = 'awaiting_review';

    public const STATUS_COMPLETED = 'completed';

    public const SOURCE_READ_HERE = 'read_here';

    public const SOURCE_ALREADY_READ = 'already_read';

    protected $fillable = [
        'book_id',
        'user_id',
        'pages_per_day',
        'current_page',
        'furthest_page',
        'status',
        'completion_source',
        'last_read_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'pages_per_day' => 'integer',
            'current_page' => 'integer',
            'furthest_page' => 'integer',
            'last_read_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function readingDays(): HasMany
    {
        return $this->hasMany(BookReadingDay::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(BookBookmark::class);
    }

    public function isFinished(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function wasAlreadyRead(): bool
    {
        return $this->completion_source === self::SOURCE_ALREADY_READ;
    }
}
