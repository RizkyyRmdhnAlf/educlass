@props(['title', 'scripts' => []])
@php
    $user = auth()->user();
    $unread = $user->inbox()->whereNull('read_at')->count();
    $menu = match ($user->role) {
        'student' => [
            ['student.home', 'Beranda', 'home', ['student.home', 'student.schedule']],
            ['student.courses.index', 'Kelas', 'book', ['student.courses.*', 'student.materials.*', 'student.assignments.*']],
            ['student.attendance', 'Absen', 'scan', ['student.attendance*', 'attendance.qr']],
            ['student.exams.index', 'Ujian', 'pencil', ['student.exams.*', 'student.attempts.*']],
            ['student.grades', 'Nilai', 'chart', ['student.grades']],
        ],
        'teacher' => [
            ['teacher.home', 'Beranda', 'home', ['teacher.home']],
            ['teacher.courses.index', 'Kelas', 'book', ['teacher.courses.*', 'teacher.materials.*', 'teacher.assignments.*', 'teacher.submissions.*']],
            ['teacher.attendance.index', 'Absensi', 'scan', ['teacher.attendance.*']],
            ['teacher.questions.index', 'Bank soal', 'layers', ['teacher.questions.*']],
            ['teacher.exams.index', 'Ujian', 'pencil', ['teacher.exams.*', 'teacher.attempts.*']],
            ['teacher.recap', 'Rekap', 'chart', ['teacher.recap']],
        ],
        default => [
            ['admin.home', 'Beranda', 'home', ['admin.home']],
            ['admin.users.index', 'Pengguna', 'users', ['admin.users.*']],
            'Data akademik',
            ['admin.classes.index', 'Kelas', 'school', ['admin.classes.*']],
            ['admin.subjects.index', 'Mata pelajaran', 'book', ['admin.subjects.*']],
            ['admin.courses.index', 'Penugasan guru', 'clipboard', ['admin.courses.*']],
            ['admin.terms.index', 'Semester dan periode', 'calendar', ['admin.terms.*']],
            'Laporan',
            ['admin.reports.attendance', 'Kehadiran', 'list', ['admin.reports.attendance']],
            ['admin.reports.assignments', 'Pembelajaran', 'chart', ['admin.reports.assignments']],
            ['admin.exams.index', 'Ujian', 'pencil', ['admin.exams.*', 'admin.attempts.*']],
            ['admin.reports.indicators', 'Indikator pilot', 'eye', ['admin.reports.indicators']],
            'Sistem',
            ['admin.audit', 'Log audit', 'history', ['admin.audit']],
            ['admin.settings', 'Pengaturan', 'settings', ['admin.settings']],
        ],
    };
@endphp
<x-layouts.base :title="$title" :body-class="$user->isStudent() ? 'has-tabbar' : ''" :scripts="$scripts">
    <a class="skip" href="#isi">Langsung ke isi</a>
    <div class="shell">
        <aside class="side" id="menu" aria-label="Menu utama">
            <div class="side-brand"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>{{ config('app.name') }}</div>
            <nav>
                @foreach ($menu as $item)
                    @if (is_string($item))
                        <div class="group">{{ $item }}</div>
                    @else
                        <a href="{{ route($item[0]) }}" @if(request()->routeIs($item[3])) aria-current="page" @endif><x-icon :name="$item[2]" />{{ $item[1] }}</a>
                    @endif
                @endforeach
            </nav>
        </aside>
        <header class="topbar">
            <button type="button" class="icon-btn menu-btn" data-menu aria-controls="menu" aria-expanded="false" aria-label="Buka menu"><x-icon name="menu" /></button>
            <a class="school" href="/"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span><span>{{ $schoolName }}</span></a>
            <a class="icon-btn" href="{{ route('notifications') }}" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}"><x-icon name="bell" size="22" />@if($unread)<span class="badge-count" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>@endif</a>
            <a class="icon-btn" href="{{ route('profile') }}" aria-label="Profil {{ $user->name }}"><x-icon name="user" size="24" /></a>
        </header>
        <main class="main" id="isi" tabindex="-1">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
    @if ($user->isStudent())
        <nav class="tabbar" aria-label="Menu cepat">
            @foreach ($menu as $item)
                <a href="{{ route($item[0]) }}" @if(request()->routeIs($item[3])) aria-current="page" @endif><x-icon :name="$item[2]" size="22" />{{ $item[1] }}</a>
            @endforeach
        </nav>
    @endif
</x-layouts.base>
