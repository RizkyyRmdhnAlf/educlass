<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AccountService
{
    /** Kata sandi sementara yang mudah disalin tangan: tanpa huruf/angka yang mirip. */
    public function temporaryPassword(): string
    {
        $letters = 'abcdefghjkmnpqrstuvwxyz';
        $pick = fn (string $set, int $n) => implode('', array_map(fn () => $set[random_int(0, strlen($set) - 1)], range(1, $n)));

        return $pick($letters, 4).'-'.$pick('23456789', 4).'-'.$pick($letters, 3);
    }

    /** @return array{0: User, 1: string} */
    public function create(array $data): array
    {
        $password = $this->temporaryPassword();

        $user = DB::transaction(function () use ($data, $password) {
            $user = User::create([
                'name' => $data['name'], 'username' => $data['username'], 'email' => $data['email'] ?? null, 'role' => $data['role'],
                'password' => $password, 'is_active' => true, 'must_change_password' => true,
            ]);
            if ($user->isStudent()) {
                $student = $user->student()->create(['nis' => $data['nis']]);
                if (! empty($data['class_id'])) {
                    $this->moveToClass($student, Classroom::findOrFail($data['class_id']));
                }
            } elseif ($user->isTeacher()) {
                $user->teacher()->create(['nip' => ($data['nip'] ?? null) ?: null]);
            }
            Audit::log('akun.buat', $user, 'Membuat akun '.User::ROLES[$user->role]." {$user->name}");

            return $user;
        });

        return [$user, $password];
    }

    public function resetPassword(User $user): string
    {
        $password = $this->temporaryPassword();
        $user->forceFill(['password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        Audit::log('akun.reset_sandi', $user, "Mereset kata sandi {$user->name}");

        return $password;
    }

    /** Satu siswa hanya punya satu rombel aktif per semester; pindah kelas tidak menghapus riwayat. */
    public function moveToClass(Student $student, Classroom $classroom): void
    {
        $current = Enrollment::with('classroom')->where('student_id', $student->id)->whereNull('left_at')
            ->whereHas('classroom', fn ($q) => $q->where('academic_term_id', $classroom->academic_term_id))->get();
        if ($current->contains('class_id', $classroom->id)) {
            return;
        }

        DB::transaction(function () use ($student, $classroom, $current) {
            Enrollment::whereIn('id', $current->pluck('id'))->update(['left_at' => now()]);
            Enrollment::updateOrCreate(['class_id' => $classroom->id, 'student_id' => $student->id], ['left_at' => null]);
            Audit::log('kelas.anggota', $classroom, "{$student->user->name} masuk {$classroom->name}".($current->isNotEmpty() ? " (pindah dari {$current->first()->classroom->name})" : ''));
        });
    }

    /** @return array{0: array, 1: array<string>} */
    public function parseCsv(string $path): array
    {
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($path));
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $raw);
        rewind($handle);
        $first = strtok($raw, "\r\n") ?: '';
        $sep = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';

        $header = array_map(fn ($h) => Str::snake(Str::lower(trim((string) $h))), fgetcsv($handle, null, $sep, '"', '') ?: []);
        if ($missing = array_diff(['peran', 'nama', 'username', 'nomor_induk'], $header)) {
            return [[], ['Kolom wajib belum ada: '.implode(', ', $missing).'.']];
        }

        $classes = Classroom::whereHas('term', fn ($q) => $q->where('is_active', true))->get()->keyBy(fn ($c) => Str::lower($c->name));
        $roles = ['siswa' => 'student', 'guru' => 'teacher'];
        $rows = $errors = $seen = [];
        for ($line = 2; ($cells = fgetcsv($handle, null, $sep, '"', '')) !== false; $line++) {
            if (trim(implode('', array_map('strval', $cells))) === '') {
                continue;
            }
            $r = array_map(fn ($v) => trim((string) $v), array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), '')));
            $role = $roles[Str::lower($r['peran'])] ?? null;
            $row = [
                'role' => $role, 'name' => $r['nama'], 'username' => Str::lower($r['username']), 'email' => Str::lower($r['email'] ?? '') ?: null,
                'nis' => $role === 'student' ? $r['nomor_induk'] : null, 'nip' => $role === 'teacher' ? ($r['nomor_induk'] ?: null) : null,
                'class_id' => null, 'class_name' => $r['kelas'] ?? '',
            ];

            $v = Validator::make($row, [
                'role' => ['required'], 'name' => ['required', 'max:150'],
                'username' => ['required', 'max:60', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
                'email' => ['nullable', 'email', 'unique:users,email'],
                'nis' => [$role === 'student' ? 'required' : 'nullable', 'max:30', 'unique:students,nis'],
                'nip' => ['nullable', 'max:30', 'unique:teachers,nip'],
            ], ['role.required' => 'peran harus "siswa" atau "guru".', 'username.regex' => 'username hanya boleh huruf kecil, angka, titik, garis bawah, dan tanda hubung.', 'nis.required' => 'nomor induk siswa wajib diisi.']);
            foreach ($v->errors()->all() as $message) {
                $errors[] = "Baris {$line}: {$message}";
            }
            foreach (['username', 'email', 'nis', 'nip'] as $field) {
                if ($row[$field] && isset($seen[$field][$row[$field]])) {
                    $errors[] = "Baris {$line}: {$field} {$row[$field]} sama dengan baris {$seen[$field][$row[$field]]}.";
                }
                $seen[$field][$row[$field] ?? ''] = $line;
            }
            if ($role === 'student' && $row['class_name'] !== '') {
                $class = $classes->get(Str::lower($row['class_name']));
                $class ? $row['class_id'] = $class->id : $errors[] = "Baris {$line}: kelas {$row['class_name']} tidak ada di semester aktif.";
            }
            $rows[] = $row;
        }
        if (! $rows && ! $errors) {
            $errors[] = 'Berkas tidak berisi baris akun.';
        }
        if (count($rows) > 1000) {
            $errors[] = 'Maksimal 1.000 akun per berkas. Pecah berkasnya menjadi beberapa bagian.';
        }

        return [$rows, $errors];
    }

    public function import(array $rows): array
    {
        set_time_limit(300); // hashing kata sandi sengaja lambat

        return DB::transaction(fn () => array_map(function ($row) {
            [$user, $password] = $this->create($row);

            return [$user->name, User::ROLES[$user->role], $row['class_name'], $user->username, $password];
        }, $rows));
    }
}
