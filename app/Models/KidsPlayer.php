<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KidsPlayer extends Model
{
    protected $fillable = ['token', 'name', 'age', 'class_name'];

    protected $casts = [
        'age' => 'integer',
    ];

    public function scores(): HasMany
    {
        return $this->hasMany(KidsScore::class);
    }

    public function classLabel(): string
    {
        $class = trim($this->class_name);

        return preg_match('/^\d/', $class) ? 'Class '.$class : $class;
    }
}
