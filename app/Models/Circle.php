<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Circle extends Model
{
    public const KIND_FRIENDS = 'friends';

    public const KIND_CLASS = 'class';

    public const KIND_FAMILY = 'family';

    public const KINDS = [
        self::KIND_FRIENDS,
        self::KIND_CLASS,
        self::KIND_FAMILY,
    ];

    protected $fillable = [
        'owner_user_id',
        'name',
        'kind',
        'invite_code',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CircleMember::class);
    }

    public function isFamily(): bool
    {
        return $this->kind === self::KIND_FAMILY;
    }
}
