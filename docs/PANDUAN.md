# EduClass

Aplikasi web untuk SMA: absensi QR per sesi, materi dan tugas, serta ujian online. Dibuat dari PRD versi 1.0 (23 Desember 2026) dengan Laravel 13. Siswa memakainya dari browser ponsel dan bisa memasangnya ke layar utama; guru dan admin memakai dashboard di laptop.

## Mencoba di komputer sendiri

Butuh **PHP 8.3 atau lebih baru** dengan ekstensi pdo_sqlite, mbstring, openssl, fileinfo, dan zip (gd disarankan). Kode dari GitHub tidak memuat folder `vendor`, jadi pasang juga [Composer](https://getcomposer.org); berkas `jalankan` akan memakainya otomatis saat pertama kali. Paket zip rilis sudah memuat `vendor` dan tidak butuh Composer. Pengguna Windows paling mudah memakai [Laravel Herd](https://herd.laravel.com); XAMPP dengan PHP 8.2 tidak cukup.

1. Unduh atau clone repo ini (atau ekstrak zip rilis).
2. Windows: klik dua kali `jalankan.bat`. macOS/Linux: `./jalankan.sh`.
3. Buka http://127.0.0.1:8000

| Peran | Username | Kata sandi |
|---|---|---|
| Siswa | `siswa` | `belajar123` |
| Guru Matematika | `guru` | `belajar123` |
| Admin | `admin` | `belajar123` |

Di halaman login ada tombol **Siswa**, **Guru**, dan **Admin** untuk langsung masuk tanpa mengetik. Tombol ini hanya muncul bila `DEMO_LOGIN=true` di `.env`; `educlass:install --demo` mengaktifkannya otomatis. Biarkan `false` di server sekolah.

Semua nama di data demo fiktif. Satu sesi absensi dan satu ujian sengaja dibuka supaya bisa langsung dicoba. Untuk mengulang dari awal, hapus `database/database.sqlite`, lalu `php artisan educlass:install --demo`.

**Mencoba dengan ponsel.** Jalankan `./jalankan.sh 0.0.0.0` lalu buka `http://IP-KOMPUTER:8000` di ponsel pada Wi-Fi yang sama. Browser hanya mengizinkan kamera di dalam aplikasi lewat HTTPS, jadi saat uji coba lokal pindai QR dengan aplikasi kamera ponsel atau ketik kodenya.

## Memasang untuk sekolah

Siapkan server Linux dengan PHP-FPM 8.3+, Nginx, dan PostgreSQL (atau MySQL/MariaDB).

```
cp .env.example .env
# isi di .env: APP_ENV=production, APP_URL=https://..., DB_*, MAIL_*, SESSION_SECURE_COOKIE=true
composer install --no-dev --optimize-autoloader
php artisan educlass:install          # membuat admin pertama, tanpa data demo
php artisan optimize
chown -R www-data storage bootstrap/cache
```

- Contoh konfigurasi Nginx: `docs/nginx.conf.example`. Akar situs harus folder `public`.
- Tambahkan cron ini. Tugasnya menutup ujian yang waktunya habis, mencadangkan data tiap malam, dan membersihkan notifikasi lama:
  `* * * * * cd /var/www/educlass && php artisan schedule:run >> /dev/null 2>&1`
- Salin `storage/backups` ke tempat lain. Cadangan di server yang sama ikut hilang bila servernya rusak.
- Jika memakai proxy atau Cloudflare, isi `TRUSTED_PROXIES` di `.env`.

Setelah itu masuk sebagai admin dan isi berurutan: Semester, Mata pelajaran, Kelas, Pengguna (bisa impor CSV), lalu Penugasan guru.

## Perintah

| Perintah | Guna |
|---|---|
| `php artisan educlass:install [--demo]` | Menyiapkan basis data dan admin pertama |
| `php artisan educlass:cadangkan` | Cadangan basis data dan berkas ke `storage/backups` (14 terbaru disimpan) |
| `php artisan educlass:pulihkan <zip>` | Memulihkan cadangan |
| `php artisan educlass:tutup-ujian` | Menutup percobaan yang waktunya habis (dijalankan cron) |
| `composer install && vendor/bin/phpunit` | Menjalankan pengujian |
| `php artisan educlass:data-uji-beban`, `node tests/beban/ujian.mjs` | Uji beban; hanya di staging |

## Keputusan yang diambil sementara

PRD bab 13 masih menunggu jawaban sekolah. Pilihan di bawah dipakai supaya aplikasi bisa jalan.

| Pertanyaan PRD | Yang dipakai sekarang | Cara mengubah |
|---|---|---|
| Absensi per mapel atau per hari | Per sesi mapel | Absensi harian perlu pengembangan |
| Aturan terlambat | Lewat 15 menit, sesi tutup 90 menit | Pengaturan, atau per sesi oleh guru |
| Bobot nilai | Rata-rata tugas berbobot; nilai ujian ditampilkan terpisah | Bobot per tugas |
| Ujian susulan | Guru menyetujui per siswa dengan alasan | – |
| Akses kunci dan pembahasan | Guru memilih per ujian, tampil setelah hasil terbit | Pengaturan bisa melarangnya untuk semua |
| Kewenangan admin atas jawaban ujian | Tertutup. Guru memberi akses per ujian, berbatas waktu, setiap pembukaan tercatat | – |
| Retensi data | Tidak ada penghapusan otomatis data siswa | **Tetapkan bersama sekolah sebelum peluncuran** |
| Perangkat siswa | Kode sesi dan pencatatan manual sebagai pengganti QR | – |

## Cakupan PRD

Semua P0 tersedia. Dari P1, impor akun lewat CSV sudah ada karena bab 3 memintanya; impor bank soal, push notification, analitik lanjutan, dan forum belum. P2 dan daftar "di luar MVP" tidak dibuat. Rumus matematika ditulis sebagai teks biasa atau gambar soal.

## Struktur kode

- `app/Services` berisi aturan bisnis: `AttendanceService`, `SubmissionService`, `ExamService`, `AccountService`.
- `app/Policies` berisi hak akses per objek, diperiksa di setiap permintaan.
- `app/Http/Controllers/{Student,Teacher,Admin}` dan `resources/views/{student,teacher,admin}` mengikuti peran.
- `public/js/ujian.js` adalah layar ujian (simpan otomatis, luring, timer server). Tidak ada proses build JavaScript.
- `tests/Feature` mengikuti kriteria penerimaan PRD.

Komponen pihak ketiga: Laravel dan dependensinya (MIT/BSD), jsQR (Apache-2.0), qrcode-generator (MIT), ikon Lucide (ISC), font Atkinson Hyperlegible Next (OFL). Berkas lisensinya ada di `public/vendor` dan `public/fonts`.
