<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function home()
    {
        return match (auth()->user()->role) {
            'student' => redirect()->route('student.home'),
            'teacher' => redirect()->route('teacher.home'),
            default => redirect()->route('admin.home'),
        };
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['username' => ['required', 'string', 'max:190'], 'password' => ['required', 'string', 'max:200']]);

        $login = Str::lower(trim($data['username']));
        // Per akun dan per alamat: satu sekolah sering berbagi satu IP, jadi batas IP jauh lebih longgar.
        $keys = ['login:'.sha1($login) => 5, 'login-ip:'.$request->ip() => 100];
        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['username' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.max(1, (int) ceil(RateLimiter::availableIn($key) / 60)).' menit.']);
            }
        }

        $user = User::where('username', $login)->orWhere('email', $login)->first();
        // Hash tetap dihitung walau akun tidak ada, supaya waktu respons tidak membocorkan username.
        $valid = Hash::check($data['password'], $user?->password ?? '$2y$12$za3Ciu/CCLrGnxgNBek8PuVaX6ZNqS6DRcJv/WyI.IzP2yRoe.UdS');

        if (! $user || ! $valid) {
            foreach ($keys as $key => $max) {
                RateLimiter::hit($key, 300);
            }
            throw ValidationException::withMessages(['username' => 'Username atau kata sandi salah.']);
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages(['username' => 'Akun ini dinonaktifkan. Hubungi admin sekolah.']);
        }

        RateLimiter::clear('login:'.sha1($login));
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:190']]);
        Password::sendResetLink(['email' => Str::lower($request->string('email')), 'is_active' => true]);

        // Jawaban sama untuk email terdaftar maupun tidak.
        return back()->with('ok', 'Jika email itu terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim. Tidak punya email? Minta admin sekolah meresetnya.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'], 'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
            Audit::log('akun.reset_sandi', $user, "Kata sandi {$user->name} diatur ulang lewat email");
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', 'Kata sandi baru tersimpan. Silakan masuk.')
            : back()->withErrors(['email' => 'Tautan ini tidak berlaku lagi. Minta tautan baru.']);
    }

    public function showChange()
    {
        return view('auth.change', ['forced' => auth()->user()->must_change_password]);
    }

    public function change(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRule::defaults()],
        ]);

        // Sesi di perangkat lain ikut berakhir karena middleware auth.session memeriksa hash kata sandi.
        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();
        Audit::log('akun.ganti_sandi', $user, "{$user->name} mengganti kata sandi");

        return redirect('/')->with('ok', 'Kata sandi diganti.');
    }
}
