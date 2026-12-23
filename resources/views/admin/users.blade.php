<x-layouts.app title="Pengguna">
    <header class="page-head"><div class="row between"><div><h1>Pengguna</h1><p class="muted">{{ $counts['student'] ?? 0 }} siswa, {{ $counts['teacher'] ?? 0 }} guru, {{ $counts['admin'] ?? 0 }} admin</p></div><div class="row"><a class="btn" href="{{ route('admin.users.import') }}"><x-icon name="upload" size="18" />Impor CSV</a><a class="btn primary" href="{{ route('admin.users.create', ['peran' => request('peran')]) }}"><x-icon name="plus" />Tambah akun</a></div></div></header>
    <form class="filters" method="get">
        <x-field name="cari" label="Nama, username, atau nomor induk" type="search" :value="request('cari')" />
        <x-field name="peran" label="Peran" :value="request('peran')" :options="\App\Models\User::ROLES"><option value="">Semua peran</option></x-field>
        <x-field name="kelas" label="Kelas" :value="request('kelas')" :options="$classes->pluck('name', 'id')"><option value="">Semua kelas</option></x-field>
        <x-field name="status" label="Status" :value="request('status')" :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"><option value="">Semua status</option></x-field>
        <button class="btn">Terapkan</button>
    </form>
    <section class="sheet"><div class="scroll" tabindex="0" role="region" aria-label="Tabel, bisa digeser ke samping"><table><thead><tr><th>Nama</th><th>Peran</th><th>Username</th><th>Nomor induk</th><th>Kelas</th><th>Masuk terakhir</th><th>Status</th></tr></thead><tbody>
        @forelse ($users as $u)<tr><td><a class="strong" href="{{ route('admin.users.edit', $u) }}">{{ $u->name }}</a></td><td>{{ \App\Models\User::ROLES[$u->role] }}</td><td>{{ $u->username }}</td><td>{{ $u->student->nis ?? $u->teacher->nip ?? '–' }}</td><td>{{ $u->student?->classrooms->first(fn ($c) => $c->term->is_active)?->name ?? '–' }}</td><td class="nowrap">{{ $u->last_login_at ? tgl_jam($u->last_login_at) : 'Belum pernah' }}</td><td><x-chip :state="$u->is_active ? 'aktif' : 'nonaktif'" /></td></tr>
        @empty<tr><td colspan="7"><x-empty title="Tidak ada akun yang cocok" /></td></tr>@endforelse
    </tbody></table></div>{{ $users->links() }}</section>
</x-layouts.app>
