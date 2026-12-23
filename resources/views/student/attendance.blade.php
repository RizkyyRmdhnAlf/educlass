<x-layouts.app title="Absensi" :scripts="['vendor/jsqr.min.js', 'js/absen.js']">
    <header class="page-head"><h1>Absensi</h1></header>

    <div class="cols-2">
        <section class="sheet pad stack" data-checkin data-url="{{ route('student.attendance.store', [], false) }}">
            @php $pending = $openSessions->filter(fn ($s) => $s->records->isEmpty()); @endphp
            <div class="stack-s">
                <h2>{{ $pending->isNotEmpty() ? 'Sesi dibuka: '.$pending->map(fn ($s) => $s->course->subject->name)->join(', ', ' dan ') : 'Isi absensi' }}</h2>
                <p class="muted">{{ $pending->isNotEmpty() ? 'Pindai QR di layar guru, atau ketik kodenya.' : 'Tidak ada sesi yang menunggumu saat ini. Sesi muncul di sini begitu guru membukanya.' }}</p>
            </div>
            <div class="result" data-result hidden aria-live="polite"></div>
            <div class="stack" data-forms>
                <div class="scanner" data-scanner hidden><video muted playsinline aria-label="Gambar kamera"></video></div>
                <p class="error" data-error role="alert" hidden></p>
                <button type="button" class="btn primary block" data-scan><x-icon name="camera" />Pindai QR</button>
                <button type="button" class="btn block" data-stop hidden>Tutup kamera</button>
                <form method="post" action="{{ route('student.attendance.store') }}" class="stack" data-code-form>
                    @csrf
                    <x-field name="code" label="Atau ketik kode sesi" class="code" maxlength="8" autocomplete="off" autocapitalize="characters" spellcheck="false" required />
                    <button class="btn block">Kirim kode</button>
                </form>
            </div>
        </section>

        <section class="stack">
            <h2>Rekap semester</h2>
            <div class="sheet tally">
                @foreach (\App\Models\AttendanceRecord::STATUSES as $k => $label)<div><b>{{ $totals[$k] ?? 0 }}</b><span>{{ $label }}</span></div>@endforeach
            </div>
            <div class="sheet">
                @forelse ($bySubject as $name => $items)
                    <div class="line"><div class="stack-s"><span class="strong">{{ $name }}</span><div class="marks">@foreach ($items->sortBy('session.starts_at') as $r)<x-mark :status="$r->status" :title="tgl($r->session->starts_at)" />@endforeach</div></div></div>
                @empty
                    <x-empty title="Belum ada catatan kehadiran" />
                @endforelse
            </div>
            <x-legend />
        </section>
    </div>

    @if ($recent->isNotEmpty())
    <section class="stack">
        <h2>Riwayat terakhir</h2>
        <ul class="sheet lines">
            @foreach ($recent as $r)
                <li class="line"><div><div class="strong">{{ $r->session->course->subject->name }}</div><div class="sub">{{ tgl_jam($r->session->starts_at) }}{{ $r->note && ($r->method === 'manual' || $r->is_corrected) ? '. Catatan guru: '.$r->note : '' }}</div></div><x-chip :state="$r->status" /></li>
            @endforeach
        </ul>
    </section>
    @endif
</x-layouts.app>
