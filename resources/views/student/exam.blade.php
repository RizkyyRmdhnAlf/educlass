<x-layouts.app :title="$exam->title">
    <header class="page-head"><a class="back" href="{{ route('student.exams.index') }}"><x-icon name="left" size="18" />Ujian</a><h1>{{ $exam->title }}</h1><p class="muted">{{ $exam->subject->name }}, {{ $exam->teacher->user->name }}</p></header>
    @php $slot = $state['reschedule']; @endphp
    <div class="with-aside">
        <div class="stack-l">
            @if ($attempts->isNotEmpty())
                <section class="stack"><h2>Pengerjaanmu</h2>
                    <ul class="sheet lines">
                        @foreach ($attempts as $a)
                            @php $visible = $exam->results_published_at && $a->is_graded; @endphp
                            <li class="line"><div><div class="strong">{{ $a->kind === 'utama' ? 'Percobaan '.$a->attempt_no : \App\Models\ExamAttempt::KINDS[$a->kind] }}</div><div class="sub">Selesai {{ tgl_jam($a->finished_at) }}{{ $a->status === 'waktu_habis' ? ', dikumpulkan otomatis saat waktu habis' : '' }}</div></div>
                                @if ($visible)<div class="row"><strong class="num">{{ angka($a->score) }}</strong><a class="btn small" href="{{ route('student.attempts.result', $a) }}">Lihat hasil</a></div>@else<span class="muted small">Menunggu hasil</span>@endif</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($state['can'])
                <section class="sheet live pad stack">
                    <h2>{{ ['resume' => 'Lanjutkan ujian', 'susulan' => 'Ujian susulan', 'pemulihan' => 'Lanjutkan dari jawaban tersimpan'][$state['reason']] ?? 'Aturan ujian' }}</h2>
                    @if ($state['reason'] === 'resume')
                        <p>Waktu terus berjalan sejak kamu mulai. Batas akhir pukul <strong>{{ jam($state['attempt']->deadline_at) }}</strong>.</p>
                        <p><a class="btn primary" href="{{ route('student.attempts.show', $state['attempt']) }}">Lanjutkan</a></p>
                    @else
                        @php $minutes = $slot->duration_minutes ?? $exam->duration_minutes; $end = $slot->ends_at ?? $exam->ends_at; $short = $end->lt(now()->addMinutes($minutes)); @endphp
                        @if ($exam->instructions)<div class="prose">{{ teks($exam->instructions) }}</div>@endif
                        <ul class="stack-s prose bullets">
                            <li>Waktu mulai dihitung saat kamu menekan Mulai dan tidak berhenti walau halaman ditutup.</li>
                            @if ($short)<li><strong>Jadwal berakhir pukul {{ jam($end) }}, jadi waktumu tinggal {{ (int) ceil(now()->diffInMinutes($end)) }} menit.</strong></li>@endif
                            <li>Jawaban disimpan otomatis. Jika koneksi putus, tetap di halaman ini; jawaban dikirim lagi begitu tersambung.</li>
                            <li>Setelah dikirim, jawaban tidak bisa diubah.</li>
                        </ul>
                        <form method="post" action="{{ route('student.exams.start', $exam) }}" class="stack">
                            @csrf
                            <x-check name="agree" label="Saya sudah membaca aturan ini dan siap mulai" required />
                            <div><button class="btn primary">Mulai ujian</button></div>
                        </form>
                    @endif
                </section>
            @elseif ($state['reason'] !== 'attempts_used' || $attempts->isEmpty())
                <div class="note"><x-icon name="info" /><div>{{ $state['message'] }}</div></div>
            @endif
        </div>
        <aside>
            <dl class="sheet lines">
                <div class="line"><dt class="muted">Dibuka</dt><dd class="strong">{{ tgl_jam($slot->starts_at ?? $exam->starts_at) }}</dd></div>
                <div class="line"><dt class="muted">Ditutup</dt><dd class="strong">{{ tgl_jam($slot->ends_at ?? $exam->ends_at) }}</dd></div>
                <div class="line"><dt class="muted">Durasi</dt><dd class="strong">{{ $slot->duration_minutes ?? $exam->duration_minutes }} menit</dd></div>
                <div class="line"><dt class="muted">Soal</dt><dd class="strong">{{ collect(['pilihan' => 'pilihan ganda', 'esai' => 'esai'])->filter(fn ($l, $k) => $types->has($k))->map(fn ($l, $k) => $types[$k].' '.$l)->join(', ') }}</dd></div>
                @if ($exam->max_attempts > 1)<div class="line"><dt class="muted">Batas percobaan</dt><dd class="strong">{{ $exam->max_attempts }}</dd></div>@endif
            </dl>
        </aside>
    </div>
</x-layouts.app>
