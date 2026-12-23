<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** PRD 3, 5 dan 8 — akun, hak akses, keamanan */
class AccountTest extends TestCase
{
    public function test_masuk_keluar_dan_pembatasan_percobaan(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->post('/masuk', ['username' => 'ANI', 'password' => 'rahasia123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->ani->user);
        $this->post('/keluar');
        $this->assertGuest();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['username' => 'ani', 'password' => 'salah'])->assertSessionHasErrors('username');
        }
        $this->post('/masuk', ['username' => 'ani', 'password' => 'rahasia123'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->travel(6)->minutes();
        $this->post('/masuk', ['username' => 'ani', 'password' => 'rahasia123'])->assertRedirect('/');
    }

    public function test_tidak_ada_pendaftaran_publik_dan_kata_sandi_di_hash(): void
    {
        foreach (['/register', '/daftar'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->assertTrue(Hash::check('rahasia123', $this->ani->user->password));
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_dan_langsung_keluar(): void
    {
        $this->post('/masuk', ['username' => 'ani', 'password' => 'rahasia123']);
        $this->get('/siswa')->assertOk();
        $this->ani->user->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();
        $this->get('/siswa')->assertRedirect('/masuk');
        $this->post('/masuk', ['username' => 'ani', 'password' => 'rahasia123'])->assertSessionHasErrors('username');
    }

    public function test_peran_dibatasi_di_server(): void
    {
        foreach ([[$this->ani, ['/guru', '/admin', '/admin/pengguna', '/guru/bank-soal']], [$this->guruA, ['/siswa', '/admin', '/admin/log']], [$this->admin, ['/siswa', '/guru', '/guru/ujian']]] as [$who, $urls]) {
            foreach ($urls as $url) {
                $this->as($who)->get($url)->assertForbidden();
            }
        }
        $this->as($this->ani)->post('/admin/pengguna', ['role' => 'admin', 'name' => 'x', 'username' => 'x'])->assertForbidden();
        $this->as($this->ani)->get("/siswa/kelas/{$this->otherCourse->id}")->assertForbidden();
    }

    public function test_reset_kata_sandi_lewat_email(): void
    {
        Notification::fake();
        $this->post('/lupa-sandi', ['email' => 'tidakada@contoh.test'])->assertSessionHas('ok');
        Notification::assertNothingSent();
        $this->post('/lupa-sandi', ['email' => 'ani@contoh.test'])->assertSessionHas('ok');
        Notification::assertSentTo($this->ani->user, ResetPassword::class, function ($n) {
            $html = $n->toMail($this->ani->user)->render();
            $this->assertStringContainsString('/atur-sandi/'.$n->token, (string) $html);
            $this->get('/atur-sandi/'.$n->token.'?email=ani@contoh.test')->assertOk();
            $this->post('/atur-sandi', ['token' => $n->token, 'email' => 'ani@contoh.test', 'password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
            $this->post('/atur-sandi', ['token' => $n->token, 'email' => 'ani@contoh.test', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertRedirect('/masuk');
            $this->post('/atur-sandi', ['token' => $n->token, 'email' => 'ani@contoh.test', 'password' => 'lagi12345', 'password_confirmation' => 'lagi12345'])->assertSessionHasErrors('email');

            return true;
        });
        $this->assertTrue(Hash::check('baru12345', $this->ani->user->fresh()->password));
    }

    public function test_admin_membuat_akun_dengan_kata_sandi_sementara(): void
    {
        $r = $this->as($this->admin)->post('/admin/pengguna', ['role' => 'student', 'name' => 'Dodi', 'username' => 'Dodi.P', 'nis' => '555', 'class_id' => $this->course->class_id])->assertSessionHasNoErrors();
        $password = session('credential')['password'];
        $this->post('/keluar');
        $this->post('/masuk', ['username' => 'dodi.p', 'password' => $password])->assertRedirect('/');
        $this->get('/siswa')->assertRedirect('/ganti-sandi');
        $this->post('/ganti-sandi', ['current_password' => $password, 'password' => 'milikdodi1', 'password_confirmation' => 'milikdodi1'])->assertRedirect('/');
        $this->get('/siswa')->assertOk()->assertSee('X-1');
        $this->assertStringNotContainsString($password, json_encode(DB::table('audit_logs')->get()));
    }

    public function test_reset_oleh_admin_mengeluarkan_sesi_lama(): void
    {
        $this->post('/masuk', ['username' => 'ani', 'password' => 'rahasia123']);
        $this->get('/siswa')->assertOk();
        app(AccountService::class)->resetPassword($this->ani->user);
        $this->app['auth']->forgetGuards();
        $this->get('/siswa')->assertRedirect('/masuk');
    }

    public function test_impor_csv_semua_atau_tidak_sama_sekali(): void
    {
        $csv = fn (string $s) => ['file' => UploadedFile::fake()->createWithContent('akun.csv', $s)];
        $head = "peran;nama;username;nomor_induk;email;kelas\n";
        $before = User::count();
        $this->as($this->admin)->post('/admin/pengguna/impor', $csv($head."siswa;Eka;eka;901;;X-1\nsiswa;Fani;ani;902;;X-9\nkepala;Gani;gani;903;;\n"))->assertSessionHas('import_errors');
        $this->assertCount(3, session('import_errors'));
        $this->assertSame($before, User::count());

        $out = $this->as($this->admin)->post('/admin/pengguna/impor', $csv("\xEF\xBB\xBF".$head."siswa;Eka;eka;901;;x-1\nguru;Hani;hani;;hani@contoh.test;\n"))->assertOk()->streamedContent();
        $this->assertSame($before + 2, User::count());
        $this->assertStringContainsString('eka', $out);
        $this->assertSame('X-1', User::where('username', 'eka')->sole()->student->currentClassroom()->name);
    }

    public function test_pindah_kelas_mencabut_akses_tanpa_menghapus_riwayat(): void
    {
        app(AccountService::class)->moveToClass($this->ani->load('user'), $this->otherCourse->classroom);
        $this->as($this->ani)->get("/siswa/kelas/{$this->course->id}")->assertForbidden();
        $this->as($this->ani)->get("/siswa/kelas/{$this->otherCourse->id}")->assertOk();
        $this->assertSame(2, $this->ani->enrollments()->count());
    }

    public function test_header_keamanan_dan_halaman_tidak_di_cache(): void
    {
        $r = $this->as($this->ani)->get('/siswa');
        $r->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString("script-src 'self'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_pengaturan_sekolah_tervalidasi_dan_tercatat(): void
    {
        $valid = array_merge(config('educlass.defaults'), ['school_name' => 'SMA Uji', 'attendance_late_minutes' => 10]);
        $this->as($this->admin)->put('/admin/pengaturan', ['attendance_qr_seconds' => 1] + $valid)->assertSessionHasErrors('attendance_qr_seconds');
        $this->as($this->admin)->put('/admin/pengaturan', $valid)->assertSessionHasNoErrors();
        $this->get('/admin')->assertSee('SMA Uji');
        $this->assertDatabaseHas('audit_logs', ['action' => 'pengaturan.ubah']);
    }
}
