<!doctype html>
<html lang="id"><body>
<p>Halo {{ $name }},</p>
<p>Ada permintaan untuk mengatur ulang kata sandi akun {{ config('app.name') }}-mu. Buka tautan ini dalam 60 menit:</p>
<p><a href="{{ $url }}">{{ $url }}</a></p>
<p>Jika bukan kamu yang meminta, abaikan email ini. Kata sandimu tidak berubah.</p>
</body></html>
