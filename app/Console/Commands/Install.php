<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class Install extends Command
{
    protected $signature = 'educlass:install {--demo : Isi dengan data contoh untuk mencoba} {--username= : Username admin pertama} {--nama= : Nama admin pertama} {--password= : Kata sandi admin pertama}';

    protected $description = 'Menyiapkan EduClass: kunci aplikasi, basis data, dan akun admin pertama';

    public function handle(): int
    {
        if (! file_exists(base_path('.env'))) {
            copy(base_path('.env.example'), base_path('.env'));
            $this->info('Berkas .env dibuat dari .env.example.');
            $this->callSilently('key:generate', ['--force' => true]);

            return $this->reRun();
        }
        if (! config('app.key')) {
            $this->callSilently('key:generate', ['--force' => true]);
        }
        if (config('database.default') === 'sqlite' && ($file = config('database.connections.sqlite.database')) !== ':memory:' && ! file_exists($file)) {
            touch($file);
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        if (User::exists()) {
            $this->info('Basis data sudah berisi akun, jadi tidak ada yang ditambahkan. EduClass siap dipakai.');

            return self::SUCCESS;
        }

        if ($this->option('demo')) {
            if (app()->isProduction() && ! $this->confirm('APP_ENV=production. Data demo memakai kata sandi yang diketahui umum. Tetap lanjut?')) {
                return self::FAILURE;
            }
            $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
            $this->enableDemoLogin();
            $this->newLine();
            $this->info('Data demo siap. Kata sandi semua akun: '.DemoSeeder::PASSWORD);
            $this->table(['Peran', 'Username'], [['Admin', 'admin'], ['Guru', 'guru'], ['Siswa', 'siswa']]);

            return self::SUCCESS;
        }

        $data = [
            'username' => strtolower($this->option('username') ?: $this->ask('Username admin', 'admin')),
            'name' => $this->option('nama') ?: $this->ask('Nama admin', 'Admin Sekolah'),
            'password' => $this->option('password') ?: $this->secret('Kata sandi admin (minimal 8 karakter, ada huruf dan angka)'),
        ];
        $v = Validator::make($data, ['username' => ['required', 'regex:/^[a-z0-9._-]+$/'], 'name' => ['required'], 'password' => ['required', Password::defaults()]]);
        if ($v->fails()) {
            $this->error($v->errors()->first());

            return self::FAILURE;
        }
        DB::transaction(fn () => User::create($data + ['role' => 'admin', 'is_active' => true]));
        $this->info("Admin {$data['username']} dibuat. Masuk lalu buat semester, mapel, kelas, dan akun.");

        return self::SUCCESS;
    }

    /** Menampilkan tombol akun demo di halaman login. */
    private function enableDemoLogin(): void
    {
        $path = app()->environmentFilePath();
        $env = (string) file_get_contents($path);
        $new = preg_replace('/^DEMO_LOGIN=[^\r\n]*/m', 'DEMO_LOGIN=true', $env, -1, $count);
        file_put_contents($path, $count ? $new : rtrim($env)."\n\nDEMO_LOGIN=true\n");
    }

    /** .env baru hanya terbaca oleh proses baru. */
    private function reRun(): int
    {
        $args = [PHP_BINARY, base_path('artisan'), 'educlass:install'];
        foreach (['demo'] as $flag) {
            $this->option($flag) && $args[] = "--{$flag}";
        }
        foreach (['username', 'nama', 'password'] as $key) {
            $this->option($key) && $args[] = "--{$key}=".$this->option($key);
        }
        $env = array_merge(getenv(), array_fill_keys(['APP_KEY'], false));
        $process = proc_open($args, [STDIN, STDOUT, STDERR], $pipes, base_path(), array_filter($env, fn ($v) => $v !== false));

        return is_resource($process) ? proc_close($process) : self::FAILURE;
    }
}
