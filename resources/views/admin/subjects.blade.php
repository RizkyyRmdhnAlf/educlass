<x-layouts.app title="Mata pelajaran">
    <header class="page-head"><h1>Mata pelajaran</h1></header>
    <div class="with-aside">
        <div class="sheet lines">@forelse ($subjects as $s)<div class="line"><details><summary>{{ $s->name }} <span class="muted small">{{ $s->code }}</span></summary>
            <form method="post" action="{{ route('admin.subjects.update', $s) }}" class="filters">@csrf @method('put')<x-field name="code" :id="'kode-'.$s->id" label="Kode" :value="$s->code" maxlength="12" required /><x-field name="name" :id="'nama-'.$s->id" label="Nama" :value="$s->name" maxlength="80" required /><button class="btn small">Simpan</button></form>
            @if (! $s->courses_count)<x-action :to="route('admin.subjects.destroy', $s)" method="delete" kind="link danger" confirm="Hapus {{ $s->name }}?">Hapus mapel</x-action>@endif</details><span class="muted small">{{ $s->courses_count }} penugasan</span></div>
        @empty<x-empty title="Belum ada mata pelajaran" />@endforelse</div>
        <form method="post" action="{{ route('admin.subjects.store') }}" class="sheet pad stack">@csrf<h2>Tambah mapel</h2><x-field name="code" label="Kode" maxlength="12" placeholder="MTK" required /><x-field name="name" label="Nama" maxlength="80" placeholder="Matematika" required /><div><button class="btn primary">Tambah mapel</button></div></form>
    </div>
</x-layouts.app>
