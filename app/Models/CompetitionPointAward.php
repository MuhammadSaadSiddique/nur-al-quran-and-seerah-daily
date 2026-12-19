<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionPointAward extends Model
{
    protected $fillable = [
        'competition_id',
        'user_id',
        'action',
        'points',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
