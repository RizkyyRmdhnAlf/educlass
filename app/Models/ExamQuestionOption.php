<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamQuestionOption extends Model
{
    public $timestamps = false;

    protected $hidden = ['is_correct'];

    protected $casts = ['is_correct' => 'boolean'];
}
