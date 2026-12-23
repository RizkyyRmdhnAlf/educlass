<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicTerm extends Model
{
    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean'];

    public function classrooms(): HasMany { return $this->hasMany(Classroom::class); }

    public static function current(): ?self
    {
        return static::where('is_active', true)->first();
    }
}
