<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReadingDay extends Model
{
    protected $fillable = [
        'book_membership_id',
        'read_on',
        'pages_advanced',
        'pages_goal',
    ];

    protected function casts(): array
    {
        return [
            'pages_advanced' => 'integer',
            'pages_goal' => 'integer',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(BookMembership::class, 'book_membership_id');
    }
}
