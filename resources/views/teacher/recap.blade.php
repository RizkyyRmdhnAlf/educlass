<x-layouts.app title="Rekap">
    <header class="page-head"><h1>Rekap kelas</h1></header>
    @if (! $course)<div class="sheet"><x-empty title="Belum ada kelas untuk direkap" /></div>@else
    <form class="filters" method="get">
        <x-field name="ruang" label="Kelas dan mapel" :value="$course->id" :options="$courses->mapWithKeys(fn ($c) => [$c->id => $c->label.($c->classroom->term->is_active ? '' : ' ('.$c->classroom->term->name.')')])" />
        <x-field name="dari" label="Dari" type="date" :value="$from->toDateString()" /><x-field name="sampai" label="Sampai" type="date" :value="$to->toDateString()" />
        <button class="btn">Terapkan</button><button class="btn" name="unduh" value="csv"><x-icon name="download" size="18" />Unduh CSV</button>
    </form>
    <section class="stack"><h2>Kehadiran</h2>
        <div class="sheet scroll" tabindex="0" role="region" aria-label="Tabel kehadiran, bisa digeser ke samping"><table class="ledger"><thead><tr><th class="name">Nama</th>@foreach ($recap['sessions'] as $s)<th class="cell" title="{{ tgl_jam($s->starts_at) }}">{{ $s->starts_at->format('d') }}<br>{{ $s->starts_at->translatedFormat('M') }}</th>@endforeach<th class="n">Kehadiran</th></tr></thead><tbody>
            @forelse ($recap['rows'] as $r)<tr><td class="name strong">{{ $r['student']->user->name }}</td>@foreach ($recap['sessions'] as $s)<td class="cell"><x-mark :status="$r['marks'][$s->id]" :title="tgl($s->starts_at)" /></td>@endforeach<td class="n strong">{{ $r['rate'] !== null ? $r['rate'].'%' : '–' }}</td></tr>
            @empty<tr><td><x-empty title="Belum ada siswa" /></td></tr>@endforelse
        </tbody></table></div><x-legend /><p class="muted small">Kehadiran = hadir dan terlambat dibagi semua sesi yang sudah punya status.</p>
    </section>
    <section class="stack"><h2>Nilai</h2>
        @if ($recap['assignments']->isEmpty() && $recap['exams']->isEmpty())<div class="sheet"><x-empty title="Belum ada tugas atau ujian pada periode ini" /></div>@else
        <div class="sheet scroll" tabindex="0" role="region" aria-label="Tabel nilai, bisa digeser ke samping"><table class="ledger"><thead><tr><th class="name">Nama</th>@foreach ($recap['assignments'] as $a)<th class="n">{{ Str::limit($a->title, 28) }}<br><span class="small">bobot {{ $a->weight }}</span></th>@endforeach<th class="n">Rata-rata tugas</th>@foreach ($recap['exams'] as $e)<th class="n">{{ Str::limit($e->title, 28) }}<br><span class="small">ujian</span></th>@endforeach</tr></thead><tbody>
            @foreach ($recap['rows'] as $r)<tr><td class="name strong">{{ $r['student']->user->name }}</td>@foreach ($recap['assignments'] as $a)<td class="n">{{ angka($r['scores'][$a->id] ?? null) }}</td>@endforeach<td class="n strong">{{ angka($r['average']) }}</td>@foreach ($recap['exams'] as $e)<td class="n">{{ angka($r['exams'][$e->id] ?? null) }}</td>@endforeach</tr>@endforeach
        </tbody></table></div>@endif
    </section>@endif
</x-layouts.app>
