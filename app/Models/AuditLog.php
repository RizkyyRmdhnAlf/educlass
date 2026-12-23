<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];
}
