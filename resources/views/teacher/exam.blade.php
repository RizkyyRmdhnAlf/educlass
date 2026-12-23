@php $points = $exam->questions->sum('points'); $finished = $participants->filter(fn ($p) => $p->last && ! $p->last->isRunning()); $ungraded = $finished->filter(fn ($p) => ! $p->last->is_graded); @endphp
<x-layouts.app :title="$exam->title" :scripts="['js/pantau.js']">
    <header class="page-head"><a class="back" href="{{ route('teacher.exams.index') }}"><x-icon name="left" size="18" />Ujian</a>
        <div class="row between"><div><h1>{{ $exam->title }}</h1><p class="muted">{{ $exam->subject->name }}, {{ $exam->courses->map(fn ($c) => $c->classroom->name)->join(', ') }}{{ $exam->period ? '. Periode '.$exam->period->name : '' }}</p></div><x-chip :state="$state" /></div></header>

    <section class="sheet"><div class="tally facts">
        <div><b class="num">{{ jam($exam->starts_at) }}</b><span>Dibuka {{ tgl($exam->starts_at) }}</span></div><div><b class="num">{{ jam($exam->ends_at) }}</b><span>Ditutup {{ tgl($exam->ends_at) }}</span></div>
        <div><b>{{ $exam->duration_minutes }}</b><span>Menit</span></div><div><b>{{ $exam->questions->count() }}</b><span>Soal, {{ angka($points) }} poin</span></div><div><b>{{ $participants->count() }}</b><span>Peserta</span></div></div>
        <div class="pad form-actions rule">
            @if ($state === 'draf')
                <x-action :to="route('teacher.exams.publish', $exam)" kind="primary" confirm="Jadwalkan ujian ini? Semua peserta langsung mendapat notifikasi." icon="calendar">Jadwalkan ujian</x-action>
                <a class="btn" href="{{ route('teacher.exams.edit', $exam) }}">Ubah pengaturan</a>
                <x-action :to="route('teacher.exams.destroy', $exam)" method="delete" confirm="Hapus draf ujian ini?" kind="danger">Hapus draf</x-action>
            @elseif (! $locked)
                <a class="btn" href="{{ route('teacher.exams.edit', $exam) }}">Ubah pengaturan</a>
                <x-action :to="route('teacher.exams.unpublish', $exam)" confirm="Batalkan jadwal? Ujian kembali menjadi draf dan hilang dari daftar siswa.">Batalkan jadwal</x-action>
            @elseif ($state === 'selesai')
                <x-action :to="route('teacher.exams.results', $exam)" kind="primary" confirm="Terbitkan hasil ke semua siswa?" :disabled="$ungraded->isNotEmpty()">Terbitkan hasil</x-action>
                @if ($ungraded->isNotEmpty())<span class="muted small">Periksa esai {{ $ungraded->count() }} siswa lagi sebelum menerbitkan.</span>@endif
            @elseif ($state === 'hasil_terbit')
                <x-action :to="route('teacher.exams.results.withdraw', $exam)" method="delete" confirm="Tarik hasil? Siswa tidak lagi melihat nilainya sampai diterbitkan ulang.">Tarik hasil</x-action>
            @else<span class="muted">Ujian sedang berlangsung. Soal dan aturan terkunci.</span>@endif
            @if ($exam->published_at)<a class="btn" href="{{ route('teacher.exams.csv', $exam) }}"><x-icon name="download" size="18" />Unduh hasil CSV</a>@endif
        </div></section>

    @if ($exam->published_at)
    <section class="stack" id="peserta" @if($state === 'berlangsung' || $participants->contains(fn ($p) => $p->last?->isRunning())) data-monitor="{{ route('teacher.exams.monitor', $exam, false) }}" data-questions="{{ $exam->questions->count() }}" @endif>
        <h2>Peserta</h2>
        <div class="sheet scroll" tabindex="0" role="region" aria-label="Tabel, bisa digeser ke samping"><table><thead><tr><th>Nama</th><th>Kelas</th><th>Status</th><th class="n">Terjawab</th><th class="n">Nilai</th><th><span class="sr">Tindakan</span></th></tr></thead><tbody>
            @foreach ($participants as $p)
                <tr data-student="{{ $p->student->id }}"><td class="strong">{{ $p->student->user->name }}</td><td>{{ $p->class }}</td>
                    <td data-status="{{ $p->last?->status ?? 'belum' }}">@if($p->last)<x-chip :state="$p->last->status" />@if($p->last->kind !== 'utama') <span class="muted small">{{ \App\Models\ExamAttempt::KINDS[$p->last->kind] }}</span>@endif @else<span class="muted">Belum mulai</span>@endif</td>
                    <td class="n" data-answered>{{ $p->last ? $p->last->answered_count.'/'.$exam->questions->count() : '' }}</td>
                    <td class="n strong">{{ $p->last && ! $p->last->isRunning() ? ($p->last->is_graded ? angka($p->last->score) : 'Belum final') : '' }}</td>
                    <td class="n">@if($p->last && ! $p->last->isRunning())<a href="{{ route('teacher.attempts.show', $p->last) }}">{{ $p->last->is_graded ? 'Lihat' : 'Periksa esai' }}</a>@endif</td></tr>
            @endforeach
        </tbody></table></div>
    </section>

    <section class="stack" id="susulan"><div class="row between"><h2>Susulan dan pemulihan</h2>@unless($exam->results_published_at)<button type="button" class="btn small" data-open="jadwal-ulang"><x-icon name="plus" size="18" />Jadwalkan ulang</button>@endunless</div>
        <ul class="sheet lines">@forelse ($exam->reschedules->sortByDesc('id') as $r)
            <li class="line"><div><div class="strong">{{ $r->student->user->name }}: {{ $r->kind }}</div><div class="sub">{{ tgl_jam($r->starts_at) }} sampai {{ tgl_jam($r->ends_at) }}, {{ $r->duration_minutes }} menit. Alasan: {{ $r->reason }}</div></div>
                @if($r->used_at)<span class="chip">Sudah dipakai</span>@elseif($r->ends_at->isPast())<span class="chip red">Terlewat</span>@else<x-action :to="route('teacher.reschedules.destroy', $r)" method="delete" confirm="Batalkan jadwal ulang ini?" kind="link danger">Batalkan</x-action>@endif</li>
        @empty<li><x-empty title="Belum ada jadwal ulang">Pakai susulan untuk siswa yang tidak ikut, dan pemulihan untuk siswa yang terputus jaringannya.</x-empty></li>@endforelse</ul>
    </section>
    @unless($exam->results_published_at)
    <x-dialog id="jadwal-ulang" title="Jadwalkan ulang untuk satu siswa"><form method="post" action="{{ route('teacher.exams.reschedule', $exam) }}" class="stack">@csrf
        <x-field name="student_id" label="Siswa" :options="$participants->mapWithKeys(fn ($p) => [$p->student->id => $p->student->user->name.' ('.$p->class.')'])" required />
        <fieldset><legend class="label">Jenis</legend>
            <div class="check"><input type="radio" id="k-s" name="kind" value="susulan" checked><label for="k-s">Susulan<span class="hint">Percobaan baru dengan lembar jawaban kosong.</span></label></div>
            <div class="check"><input type="radio" id="k-p" name="kind" value="pemulihan"><label for="k-p">Pemulihan<span class="hint">Melanjutkan jawaban yang tersimpan sebelum waktunya habis. Percobaan lama tetap utuh.</span></label></div></fieldset>
        <div class="pair"><x-field name="starts_at" label="Dibuka" type="datetime-local" :value="input_waktu(now())" required /><x-field name="ends_at" label="Ditutup" type="datetime-local" :value="input_waktu(now()->addMinutes($exam->duration_minutes + 30))" required /></div>
        <x-field name="duration_minutes" label="Durasi (menit)" type="number" min="1" max="600" :value="$exam->duration_minutes" class="narrow" required />
        <x-field name="reason" label="Alasan" hint="Tersimpan di log audit." minlength="5" maxlength="500" required />
        <div><button class="btn primary">Simpan jadwal ulang</button></div></form></x-dialog>
    @endunless
    @endif

    <section class="stack" id="soal"><h2>Soal</h2>
        @if ($locked)<p class="muted">Soal terkunci sejak ujian dimulai. Perubahan di bank soal tidak memengaruhi ujian ini.</p>@endif
        <ol class="sheet lines">
            @forelse ($exam->questions as $q)
                <li class="line"><div class="stack-s"><div><strong>{{ $loop->iteration }}.</strong> {{ Str::limit($q->body, 220) }}</div><div class="sub">{{ \App\Models\Question::TYPES[$q->type] }}{{ $q->image_path ? ', bergambar' : '' }}@if($q->type === 'pilihan'). Kunci: {{ Str::limit($q->options->firstWhere('is_correct', true)?->body, 60) }}@endif</div></div>
                    @if ($locked)<span class="num nowrap">{{ angka($q->points) }} poin</span>@else
                    <div class="row">
                        <form method="post" action="{{ route('teacher.exams.questions.update', [$exam, $q]) }}" class="row">@csrf @method('put')<input type="hidden" name="do" value="points"><label class="row small"><input class="input narrow" type="number" name="points" min="0.25" max="100" step="0.25" value="{{ $q->points }}"> poin</label><button class="link-btn">Simpan</button></form>
                        <form method="post" action="{{ route('teacher.exams.questions.update', [$exam, $q]) }}" class="row">@csrf @method('put')
                            @unless ($exam->shuffle_questions)<button class="icon-btn" name="do" value="up" aria-label="Naikkan soal {{ $loop->iteration }}" @disabled($loop->first)><x-icon name="up" /></button><button class="icon-btn" name="do" value="down" aria-label="Turunkan soal {{ $loop->iteration }}" @disabled($loop->last)><x-icon name="down" /></button>@endunless
                            @if($q->question_id)<button class="icon-btn" name="do" value="refresh" title="Ambil versi terbaru dari bank soal" aria-label="Ambil versi terbaru soal {{ $loop->iteration }} dari bank soal"><x-icon name="refresh" /></button>@endif
                            <button class="icon-btn" name="do" value="remove" aria-label="Keluarkan soal {{ $loop->iteration }} dari ujian"><x-icon name="trash" /></button></form>
                    </div>@endif</li>
            @empty<li><x-empty title="Belum ada soal">Centang soal dari bank soal di bawah, lalu tambahkan.</x-empty></li>@endforelse
        </ol>
        @unless ($locked)
        <form method="post" action="{{ route('teacher.exams.questions.add', $exam) }}" class="sheet pad stack">@csrf
            <div class="row between"><h3>Tambah dari bank soal {{ $exam->subject->name }}</h3><a href="{{ route('teacher.questions.create', ['mapel' => $exam->subject_id]) }}">Tulis soal baru</a></div>
            @if ($bank->isEmpty())<p class="muted">Tidak ada soal lain untuk mapel ini.</p>@else
            <div class="row between"><label class="row"><input type="checkbox" data-check-all="#bank"> Pilih semua</label><input type="search" class="input" data-filter="#bank" placeholder="Saring soal" aria-label="Saring soal"></div>
            <div class="pick-list" id="bank">@foreach ($bank as $q)<div class="check"><input type="checkbox" name="questions[]" value="{{ $q->id }}" id="q-{{ $q->id }}"><label for="q-{{ $q->id }}">{{ Str::limit($q->body, 160) }}<span class="hint">{{ \App\Models\Question::TYPES[$q->type] }}, {{ angka($q->points) }} poin{{ $q->topic ? ', '.$q->topic : '' }}</span></label></div>@endforeach</div>
            <div><button class="btn">Tambahkan ke ujian</button></div>@endif
        </form>
        @endunless
    </section>

    @if ($exam->published_at)
    <section class="stack" id="akses"><h2>Akses admin ke isi jawaban</h2><p class="muted prose">Admin hanya melihat jumlah peserta. Beri akses bila ada keperluan resmi, misalnya sengketa nilai. Setiap jawaban yang dibuka tercatat di log audit.</p>
        @if ($exam->grants->isNotEmpty())<ul class="sheet lines">@foreach ($exam->grants as $g)<li class="line"><div><div class="strong">{{ $g->user->name }}</div><div class="sub">{{ $g->expires_at->isPast() ? 'Berakhir' : 'Berlaku sampai' }} {{ tgl_jam($g->expires_at) }}. Alasan: {{ $g->reason }}</div></div><x-action :to="route('teacher.grants.destroy', $g)" method="delete" kind="link danger" confirm="Cabut akses ini?">Cabut</x-action></li>@endforeach</ul>@endif
        <details class="sheet pad"><summary>Beri akses</summary><form method="post" action="{{ route('teacher.exams.grant', $exam) }}" class="stack">@csrf
            <div class="pair"><x-field name="user_id" label="Admin" :options="$admins->pluck('name', 'id')" required /><x-field name="days" label="Berlaku (hari)" type="number" min="1" max="30" value="7" required /></div>
            <x-field name="reason" id="f-grant-reason" label="Alasan" minlength="5" maxlength="500" required /><div><button class="btn">Beri akses</button></div></form></details>
    </section>
    @endif
</x-layouts.app>
