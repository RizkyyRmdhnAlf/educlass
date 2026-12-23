<?php

/*
 | Nilai bawaan kebijakan sekolah. Admin dapat mengubahnya lewat menu Pengaturan;
 | perubahan disimpan di tabel "settings" dan menimpa nilai di berkas ini.
 */
return [
    // Tombol masuk sekali klik di halaman login. Hanya untuk demo: siapa pun bisa masuk sebagai admin.
    'demo_login' => (bool) env('DEMO_LOGIN', false),

    'defaults' => [
        'school_name' => 'SMA Contoh Nusantara',

        // Absensi
        'attendance_late_minutes' => 15,   // hadir sampai menit ke-…, setelah itu terlambat
        'attendance_duration_minutes' => 90,
        'attendance_qr_seconds' => 20,     // QR berganti setiap … detik
        'attendance_code_attempts' => 5,   // salah kode maksimal …
        'attendance_code_lock_minutes' => 5,

        // Unggahan
        'upload_max_mb' => 10,
        'upload_types' => 'pdf,doc,docx,ppt,pptx,xls,xlsx,txt,jpg,jpeg,png,zip',

        // Ujian
        'exam_autosave_seconds' => 10,
        'exam_review_allowed' => 1,        // guru boleh menampilkan kunci & pembahasan setelah hasil terbit
        'exam_require_period' => 0,        // ujian wajib berada di dalam periode ujian
    ],
];
