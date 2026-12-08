<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookBookmark extends Model
{
    protected $fillable = [
        'book_membership_id',
        'page',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'page' => 'integer',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(BookMembership::class, 'book_membership_id');
    }
}
