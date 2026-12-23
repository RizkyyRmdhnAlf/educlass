<x-layouts.app :title="$exam->title">
    <header class="page-head"><a class="back" href="{{ route('admin.exams.index') }}"><x-icon name="left" size="18" />Pemantauan ujian</a><h1>{{ $exam->title }}</h1><p class="muted">Akses khusus dari {{ $exam->teacher->user->name }} berlaku sampai {{ tgl_jam($grant?->expires_at) }}. Alasan: {{ $grant?->reason }}</p></header>
    <ul class="sheet lines">@forelse ($attempts as $a)<li><a class="line" href="{{ route('admin.attempts.show', $a) }}"><div class="title">{{ $a->student->user->name }}</div><span class="num">{{ $a->is_graded ? angka($a->score) : 'Belum final' }}</span></a></li>@empty<li><x-empty title="Belum ada jawaban" /></li>@endforelse</ul>
</x-layouts.app>
