# Prosedur saat ada gangguan

Cetak halaman ini dan simpan di ruang guru dan ruang ujian.

## Absensi

| Kejadian | Yang dilakukan guru |
|---|---|
| Ponsel siswa mati, kamera rusak, atau tidak punya kuota | Buka sesi absensi, tekan **Catat** di nama siswa, pilih **Hadir**, tulis alasannya. Sesi yang sudah selesai pun masih bisa dicatat. |
| QR tidak terbaca | Minta siswa mengetik kode enam huruf di bawah QR. Tekan **Layar penuh** agar QR lebih besar. |
| Siswa salah kode berkali-kali dan terkunci | Tunggu lima menit (bisa diubah admin), atau catat manual. |
| Kode tersebar ke luar kelas | Tekan **Ganti kode**. QR dan kode lama langsung tidak berlaku. Cocokkan daftar hadir dengan siswa di ruangan, lalu koreksi. |
| Tulisan "Koneksi ke server terputus" di layar guru | QR di layar tidak bisa dipakai sampai tersambung lagi. Jika lebih dari lima menit, absen di kertas lalu catat manual setelah tersambung. |

## Ujian

| Kejadian | Yang dilakukan |
|---|---|
| Koneksi satu siswa putus | Siswa **tetap di halaman ujian**. Jawaban tersimpan di perangkat dan dikirim otomatis saat tersambung. Waktu tetap berjalan. |
| Perangkat mati atau tertutup | Masuk lagi, dari perangkat lain pun bisa, lalu buka ujian dan tekan **Lanjutkan**. Jawaban yang sudah berstatus tersimpan akan muncul kembali. Jawaban yang belum sempat terkirim hanya ada di perangkat lama. |
| Waktu siswa habis karena gangguan | Guru membuka ujian, **Jadwalkan ulang**, pilih **Pemulihan**. Siswa melanjutkan dari jawaban tersimpan dengan waktu tambahan yang ditentukan guru. Percobaan lama tetap tersimpan. |
| Siswa tidak ikut sama sekali | **Jadwalkan ulang**, pilih **Susulan**. |
| Internet sekolah putus untuk semua siswa | Catat jam mulai dan selesai gangguan. Minta siswa tidak menutup halaman. Setelah pulih, beri **Pemulihan** kepada siswa yang waktunya habis selama gangguan. |
| Server tidak bisa dibuka | Hubungi pengelola server. Hentikan ujian, catat jamnya, lalu beri **Pemulihan** setelah server kembali. |

Hasil ujian belum bisa diterbitkan selama masih ada jadwal ulang yang belum dipakai atau esai yang belum diperiksa.

## Pengelola server

1. Cek `https://alamat-sekolah/up`. Status 200 berarti aplikasi hidup.
2. Lihat galat terbaru: `tail -100 storage/logs/laravel-$(date +%F).log`. Log tidak memuat kata sandi, token QR, atau kunci jawaban.
3. Cek ruang penyimpanan (`df -h`) dan layanan PHP-FPM, Nginx, serta basis data.
4. Jika data rusak, pulihkan cadangan terakhir. Perintah ini menimpa data sekarang, jadi buat cadangan baru dulu:

   ```
   php artisan educlass:cadangkan
   php artisan educlass:pulihkan storage/backups/educlass-TANGGAL-JAM.zip
   ```

5. Latih pemulihan ini di server staging minimal sekali sebelum pilot dan sekali tiap semester.
