<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\User;
use App\Services\AccountService;
use App\Support\Audit;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function index(Request $request)
    {
        $f = $request->validate(['peran' => ['nullable', 'in:student,teacher,admin'], 'cari' => ['nullable', 'string', 'max:80'], 'kelas' => ['nullable', 'integer'], 'status' => ['nullable', 'in:aktif,nonaktif']]);
        $users = User::with('student.classrooms.term', 'teacher')
            ->when($f['peran'] ?? null, fn ($q, $v) => $q->where('role', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('is_active', $v === 'aktif'))
            ->when($f['kelas'] ?? null, fn ($q, $v) => $q->whereHas('student.classrooms', fn ($c) => $c->where('classes.id', $v)))
            ->when($f['cari'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->whereLike('name', "%{$v}%")->orWhereLike('username', "%{$v}%")
                ->orWhereHas('student', fn ($s) => $s->whereLike('nis', "%{$v}%"))->orWhereHas('teacher', fn ($t) => $t->whereLike('nip', "%{$v}%"))))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.users', ['users' => $users, 'classes' => $this->classes(), 'counts' => User::selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role')]);
    }

    private function classes()
    {
        return Classroom::whereHas('term', fn ($q) => $q->where('is_active', true))->orderBy('grade_level')->orderBy('name')->get();
    }

    public function create(Request $request)
    {
        return view('admin.user-form', ['user' => new User(['role' => in_array($request->query('peran'), ['teacher', 'admin'], true) ? $request->query('peran') : 'student', 'is_active' => true]), 'classes' => $this->classes()]);
    }

    public function edit(User $user)
    {
        return view('admin.user-form', ['user' => $user->load('student.classrooms', 'teacher'), 'classes' => $this->classes()]);
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users')->ignore($user?->id)],
            'nis' => ['exclude_unless:role,student', 'required', 'string', 'max:30', Rule::unique('students')->ignore($user?->student?->id)],
            'nip' => ['exclude_unless:role,teacher', 'nullable', 'string', 'max:30', Rule::unique('teachers')->ignore($user?->teacher?->id)],
            'class_id' => ['exclude_unless:role,student', 'nullable', 'integer', 'exists:classes,id'],
        ];
    }

    private function clean(Request $request): void
    {
        $request->merge(['username' => Str::lower(trim((string) $request->input('username'))), 'email' => $request->input('email') ? Str::lower(trim($request->input('email'))) : null]);
    }

    public function store(Request $request)
    {
        $this->clean($request);
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]] + $this->rules(), $this->messages());
        [$user, $password] = $this->accounts->create($data);

        return redirect()->route('admin.users.edit', $user)->with('ok', "Akun {$user->name} dibuat.")
            ->with('credential', ['username' => $user->username, 'password' => $password]);
    }

    public function update(Request $request, User $user)
    {
        $this->clean($request);
        $request->merge(['role' => $user->role]); // peran tidak bisa diubah setelah akun dibuat
        $data = $request->validate($this->rules($user), $this->messages());
        $active = $request->boolean('is_active');
        if ($user->is(auth()->user()) && ! $active) {
            throw new RuleViolation('self_lockout', 'Kamu tidak bisa menonaktifkan akunmu sendiri.');
        }

        DB::transaction(function () use ($user, $data, $active) {
            $user->fill(['name' => $data['name'], 'username' => $data['username'], 'email' => $data['email'] ?? null, 'is_active' => $active]);
            $changes = collect($user->getDirty())->map(fn ($v, $k) => [$user->getOriginal($k), $v])->all();
            $user->save();
            if ($user->isStudent()) {
                $user->student->update(['nis' => $data['nis']]);
                if (! empty($data['class_id'])) {
                    $this->accounts->moveToClass($user->student, Classroom::findOrFail($data['class_id']));
                }
            } elseif ($user->isTeacher()) {
                $user->teacher->update(['nip' => $data['nip'] ?? null]);
            }
            if ($changes) {
                Audit::log('akun.ubah', $user, "Mengubah akun {$user->name}", $changes);
            }
        });

        return back()->with('ok', 'Perubahan akun disimpan.');
    }

    private function messages(): array
    {
        return ['username.regex' => 'Username hanya boleh huruf kecil, angka, titik, garis bawah, dan tanda hubung.'];
    }

    public function resetPassword(User $user)
    {
        $password = $this->accounts->resetPassword($user);

        return redirect()->route('admin.users.edit', $user)->with('ok', 'Kata sandi sementara dibuat. Semua sesi akun ini sudah dikeluarkan.')
            ->with('credential', ['username' => $user->username, 'password' => $password]);
    }

    public function showImport()
    {
        return view('admin.user-import', ['classes' => $this->classes()]);
    }

    public function template()
    {
        return Csv::download('contoh-impor-akun.csv', ['peran', 'nama', 'username', 'nomor_induk', 'email', 'kelas'], [
            ['siswa', 'Anisa Rahmawati', 'anisa.rahmawati', '240101', '', 'X-1'], ['guru', 'Budi Santoso', 'budi.santoso', '198001012005011001', 'budi@sekolah.sch.id', ''],
        ]);
    }

    /** Semua baris diperiksa dulu; bila ada satu yang salah, tidak ada akun yang dibuat. */
    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:csv,txt']]);
        [$rows, $errors] = $this->accounts->parseCsv($request->file('file')->getRealPath());
        if ($errors) {
            return back()->with('import_errors', array_slice($errors, 0, 50))->with('error', count($errors).' masalah ditemukan. Belum ada akun yang dibuat; perbaiki berkasnya lalu unggah lagi.');
        }

        $created = $this->accounts->import($rows);

        return Csv::download('akun-baru-'.now()->format('Ymd-Hi').'.csv', ['Nama', 'Peran', 'Kelas', 'Username', 'Kata sandi sementara'], $created);
    }
}
