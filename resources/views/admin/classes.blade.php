<x-layouts.app title="Kelas">
    <header class="page-head"><div class="row between"><div><h1>Kelas</h1><p class="muted">{{ $term?->name }}</p></div>@if ($term)<button type="button" class="btn primary" data-open="kelas-baru"><x-icon name="plus" />Tambah kelas</button>@endif</div></header>
    @if ($terms->count() > 1)<form class="filters" method="get"><x-field name="semester" label="Semester" :value="$term?->id" :options="$terms->pluck('name', 'id')" /><button class="btn">Tampilkan</button></form>@endif
    <ul class="sheet lines">
        @forelse ($classes as $c)<li><a class="line" href="{{ route('admin.classes.show', $c) }}"><div><div class="title">{{ $c->name }}</div><div class="sub">{{ $c->homeroomTeacher ? 'Wali kelas '.$c->homeroomTeacher->user->name : 'Belum ada wali kelas' }}</div></div><span class="muted small">{{ $c->students_count }} siswa, {{ $c->courses_count }} mapel</span></a></li>
        @empty<li><x-empty title="{{ $term ? 'Belum ada kelas di semester ini' : 'Buat semester dulu' }}">@unless($term)<a href="{{ route('admin.terms.index') }}">Buat semester</a>@endunless</x-empty></li>@endforelse
    </ul>
    @if ($term)<x-dialog id="kelas-baru" title="Tambah kelas"><form method="post" action="{{ route('admin.classes.store') }}" class="stack">@csrf<input type="hidden" name="academic_term_id" value="{{ $term->id }}">
        <div class="pair"><x-field name="name" label="Nama kelas" maxlength="40" placeholder="X-1" required /><x-field name="grade_level" label="Tingkat" :options="[10 => 'Kelas 10', 11 => 'Kelas 11', 12 => 'Kelas 12']" required /></div>
        <x-field name="homeroom_teacher_id" label="Wali kelas (opsional)" :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->user->name])"><option value="">Belum ditentukan</option></x-field>
        <div><button class="btn primary">Simpan kelas</button></div></form></x-dialog>@endif
</x-layouts.app>
