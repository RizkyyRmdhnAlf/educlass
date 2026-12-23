@props(['courses' => null, 'course' => null, 'defaults'])
<x-dialog id="buka-sesi" title="Buka sesi absensi">
    <form method="post" action="{{ route('teacher.attendance.store') }}" class="stack">
        @csrf
        @if ($course)<input type="hidden" name="course_id" value="{{ $course->id }}"><p class="strong">{{ $course->label }}</p>
        @else<x-field name="course_id" label="Kelas dan mapel" :options="$courses->mapWithKeys(fn ($c) => [$c->id => $c->label])" data-course required />@endif
        <x-field name="title" label="Pertemuan atau topik (opsional)" maxlength="150" placeholder="Pertemuan 5: Fungsi kuadrat" />
        <x-field name="starts_at" label="Mulai" type="datetime-local" hint="Kosongkan untuk mulai sekarang." />
        <div class="pair">
            <x-field name="late_minutes" label="Batas hadir (menit)" type="number" min="0" max="240" :value="$defaults['late']" hint="Setelah ini dihitung terlambat." required />
            <x-field name="duration_minutes" label="Sesi ditutup setelah (menit)" type="number" min="1" max="480" :value="$defaults['duration']" hint="Setelah ini absensi ditolak." required />
        </div>
        <div><button class="btn primary">Buka sesi</button></div>
    </form>
</x-dialog>
