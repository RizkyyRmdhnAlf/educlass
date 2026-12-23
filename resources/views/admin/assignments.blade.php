<x-layouts.app title="Penugasan guru">
    <header class="page-head"><h1>Penugasan guru</h1><p class="muted">{{ $term?->name }}. Guru hanya bisa membuka kelas dan mapel yang ditugaskan di sini.</p></header>
    @if ($classes->isEmpty() || $subjects->isEmpty())<div class="note warn"><x-icon name="info" /><div>Buat kelas dan mata pelajaran dulu sebelum menugaskan guru.</div></div>@else
    <form method="post" action="{{ route('admin.courses.store') }}" class="sheet pad filters">@csrf
        <x-field name="teacher_id" label="Guru" :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->user->name])" required /><x-field name="subject_id" label="Mata pelajaran" :options="$subjects->pluck('name', 'id')" required /><x-field name="class_id" label="Kelas" :options="$classes->pluck('name', 'id')" required /><button class="btn primary">Tugaskan</button></form>@endif
    <ul class="sheet lines">@forelse ($teachers as $t)<li class="line"><div class="stack-s"><div class="strong">{{ $t->user->name }}</div>@if ($t->courses->isEmpty())<div class="sub">Belum ada penugasan</div>@else<div class="row">@foreach ($t->courses->sortBy('classroom.name') as $c)<a class="chip" href="{{ route('admin.classes.show', $c->class_id) }}">{{ $c->label }}</a>@endforeach</div>@endif</div>
        <span class="muted small nowrap">{{ round($t->courses->flatMap->schedules->sum(fn ($s) => strtotime($s->ends) - strtotime($s->starts)) / 3600, 1) }} jam/minggu</span></li>
    @empty<li><x-empty title="Belum ada akun guru"><a href="{{ route('admin.users.create', ['peran' => 'teacher']) }}">Tambah akun guru</a></x-empty></li>@endforelse</ul>
</x-layouts.app>
