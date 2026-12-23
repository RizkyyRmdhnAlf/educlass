<x-layouts.app :title="'Kelas '.$classroom->name">
    <header class="page-head"><a class="back" href="{{ route('admin.classes.index', ['semester' => $classroom->academic_term_id]) }}"><x-icon name="left" size="18" />Kelas</a>
        <div class="row between"><div><h1>Kelas {{ $classroom->name }}</h1><p class="muted">{{ $classroom->term->name }}. Wali kelas: {{ $classroom->homeroomTeacher?->user->name ?? 'belum ditentukan' }}</p></div><button type="button" class="btn small" data-open="ubah-kelas"><x-icon name="edit" size="18" />Ubah kelas</button></div></header>

    <section class="stack"><h2>Guru dan mata pelajaran</h2>
        <ul class="sheet lines">@forelse ($classroom->courses->sortBy('subject.name') as $c)
            <li class="line"><div><div class="strong">{{ $c->subject->name }}</div><div class="sub">{{ $c->teacher->user->name }}</div></div><x-action :to="route('admin.courses.destroy', $c)" method="delete" kind="link danger" confirm="Hapus penugasan {{ $c->subject->name }} di kelas ini?">Hapus</x-action></li>
        @empty<li><x-empty title="Belum ada guru yang ditugaskan" /></li>@endforelse</ul>
        <form method="post" action="{{ route('admin.courses.store') }}" class="sheet pad filters">@csrf<input type="hidden" name="class_id" value="{{ $classroom->id }}">
            <x-field name="subject_id" label="Mata pelajaran" :options="$subjects->pluck('name', 'id')" required /><x-field name="teacher_id" label="Guru" :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->user->name])" required /><button class="btn">Tugaskan guru</button></form>
        <p class="muted small">Memilih mapel yang sudah ada akan mengganti gurunya. Materi, tugas, dan absensi lama ikut berpindah ke guru baru.</p>
    </section>

    <section class="stack" id="jadwal"><h2>Jadwal pelajaran</h2>
        <div class="cols-3">@foreach ($schedule as $day => $slots)<div class="sheet"><header><h3>{{ \App\Models\ClassSchedule::DAYS[$day] }}</h3></header><ul class="lines">@foreach ($slots as $s)<li class="line"><div><div class="strong">{{ $s->course->subject->name }}</div><div class="sub num">{{ str_replace(':', '.', $s->starts) }}–{{ str_replace(':', '.', $s->ends) }}{{ $s->room ? ', '.$s->room : '' }}</div></div><x-action :to="route('admin.schedules.destroy', $s)" method="delete" kind="link danger">Hapus</x-action></li>@endforeach</ul></div>@endforeach</div>
        @if ($classroom->courses->isNotEmpty())<form method="post" action="{{ route('admin.schedules.store', $classroom) }}" class="sheet pad filters">@csrf
            <x-field name="course_id" label="Mata pelajaran" :options="$classroom->courses->sortBy('subject.name')->mapWithKeys(fn ($c) => [$c->id => $c->subject->name])" required /><x-field name="weekday" label="Hari" :options="\App\Models\ClassSchedule::DAYS" required /><x-field name="starts" label="Mulai" type="time" required /><x-field name="ends" label="Selesai" type="time" required /><x-field name="room" label="Ruang (opsional)" maxlength="40" /><button class="btn">Tambah jam</button></form>@endif
    </section>

    <section class="stack" id="siswa"><h2>Siswa ({{ $students->count() }})</h2>
        <div class="cols-2">
            <div class="sheet scroll" tabindex="0" role="region" aria-label="Tabel, bisa digeser ke samping"><table><thead><tr><th>Nama</th><th>NIS</th><th><span class="sr">Tindakan</span></th></tr></thead><tbody>@forelse ($students as $s)<tr><td class="strong">{{ $s->user->name }}</td><td>{{ $s->nis }}</td><td class="n"><x-action :to="route('admin.classes.unenroll', [$classroom, $s])" method="delete" kind="link danger" confirm="Keluarkan {{ $s->user->name }} dari {{ $classroom->name }}? Riwayat nilai dan absensinya tetap tersimpan.">Keluarkan</x-action></td></tr>@empty<tr><td colspan="3"><x-empty title="Belum ada siswa" /></td></tr>@endforelse</tbody></table></div>
            <form method="post" action="{{ route('admin.classes.enroll', $classroom) }}" class="sheet pad stack">@csrf<h3>Siswa yang belum punya kelas di semester ini</h3>
                @if ($available->isEmpty())<p class="muted">Semua siswa aktif sudah punya kelas. Untuk memindahkan siswa, ubah kelasnya dari halaman akun siswa.</p>@else
                <input type="search" class="input" data-filter="#calon" placeholder="Cari nama atau NIS" aria-label="Cari siswa"><div class="pick-list" id="calon">@foreach ($available as $s)<div class="check"><input type="checkbox" name="students[]" value="{{ $s->id }}" id="s-{{ $s->id }}"><label for="s-{{ $s->id }}">{{ $s->user->name }}<span class="hint">{{ $s->nis }}</span></label></div>@endforeach</div><div><button class="btn primary">Masukkan ke {{ $classroom->name }}</button></div>@endif</form>
        </div>
    </section>

    <x-dialog id="ubah-kelas" title="Ubah kelas"><form method="post" action="{{ route('admin.classes.update', $classroom) }}" class="stack">@csrf @method('put')
        <div class="pair"><x-field name="name" label="Nama kelas" :value="$classroom->name" maxlength="40" required /><x-field name="grade_level" label="Tingkat" :value="$classroom->grade_level" :options="[10 => 'Kelas 10', 11 => 'Kelas 11', 12 => 'Kelas 12']" required /></div>
        <x-field name="homeroom_teacher_id" label="Wali kelas" :value="$classroom->homeroom_teacher_id" :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->user->name])"><option value="">Belum ditentukan</option></x-field>
        <div><button class="btn primary">Simpan kelas</button></div></form>
        <x-action :to="route('admin.classes.destroy', $classroom)" method="delete" kind="link danger" confirm="Hapus kelas {{ $classroom->name }}?">Hapus kelas</x-action></x-dialog>
</x-layouts.app>
