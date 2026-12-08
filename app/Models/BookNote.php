<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookNote extends Model
{
    public const VISIBILITY_PRIVATE = 'private';

    public const VISIBILITY_SHARED = 'shared';

    public const KIND_NOTE = 'note';

    public const KIND_HELP = 'help';

    protected $fillable = [
        'book_id',
        'user_id',
        'page',
        'word',
        'body',
        'visibility',
        'kind',
        'parent_id',
        'reported_at',
        'hidden_at',
    ];

    protected function casts(): array
    {
        return [
            'page' => 'integer',
            'reported_at' => 'datetime',
            'hidden_at' => 'datetime',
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

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }
}
