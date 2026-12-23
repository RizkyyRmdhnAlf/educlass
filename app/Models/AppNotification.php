<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'notifications';

    public const UPDATED_AT = null;

    protected $casts = ['read_at' => 'datetime', 'created_at' => 'datetime'];
}
