<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    protected function student(): Student
    {
        return auth()->user()->student ?? abort(403, 'Profil siswa belum dibuat. Hubungi admin sekolah.');
    }

    protected function teacher(): Teacher
    {
        return auth()->user()->teacher ?? abort(403, 'Profil guru belum dibuat. Hubungi admin sekolah.');
    }
}
