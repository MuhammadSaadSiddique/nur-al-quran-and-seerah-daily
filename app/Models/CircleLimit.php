<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CircleLimit extends Model
{
    protected $fillable = [
        'max_owned',
        'friends_cap',
        'class_cap',
        'family_child_cap',
        'family_guardian_cap',
    ];

    protected function casts(): array
    {
        return [
            'max_owned' => 'integer',
            'friends_cap' => 'integer',
            'class_cap' => 'integer',
            'family_child_cap' => 'integer',
            'family_guardian_cap' => 'integer',
        ];
    }
}
