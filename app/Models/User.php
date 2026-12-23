<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = ['student' => 'Siswa', 'teacher' => 'Guru', 'admin' => 'Admin'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function student(): HasOne { return $this->hasOne(Student::class); }

    public function teacher(): HasOne { return $this->hasOne(Teacher::class); }

    /** Notifikasi dalam aplikasi (bukan sistem notifikasi bawaan Laravel). */
    public function inbox(): HasMany { return $this->hasMany(AppNotification::class)->latest('created_at')->latest('id'); }

    public function isStudent(): bool { return $this->role === 'student'; }

    public function isTeacher(): bool { return $this->role === 'teacher'; }

    public function isAdmin(): bool { return $this->role === 'admin'; }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1).mb_substr(count($parts) > 1 ? end($parts) : '', 0, 1));
    }
}
