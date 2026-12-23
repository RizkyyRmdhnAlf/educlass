@php $state = $session->state(); $total = $roster->count(); $counts = $records->countBy('status'); $missing = $total - $records->count(); @endphp
<x-layouts.app :title="'Absensi '.$session->course->label" :scripts="['vendor/qrcode.min.js', 'js/absen-guru.js']">
    <header class="page-head"><a class="back" href="{{ route('teacher.courses.show', [$session->course_id, 'tab' => 'absensi']) }}"><x-icon name="left" size="18" />{{ $session->course->label }}</a>
        <div class="row between"><div><h1>Absensi {{ $session->course->label }}</h1><p class="muted">{{ tgl_jam($session->starts_at) }} sampai {{ jam($session->closed_at ?? $session->ends_at) }}. Batas hadir {{ jam($session->late_at) }}.{{ $session->title ? ' '.$session->title : '' }}</p></div>
            <div class="row"><x-chip :state="$state" /><a class="btn small" href="{{ route('teacher.attendance.csv', $session) }}"><x-icon name="download" size="18" />Unduh CSV</a></div></div></header>

    <div class="{{ $state === 'berlangsung' ? 'cols-2' : '' }}" data-session data-state="{{ $state }}" data-url="{{ route('teacher.attendance.status', $session, false) }}" data-total="{{ $total }}">
        @if ($state === 'berlangsung')
        <section class="sheet">
            <div class="projector" data-projector>
                <div class="qr" data-qr role="img" aria-label="QR absensi, berganti berkala"></div>
                <div class="stack">
                    <p class="big">Pindai QR lewat menu Absen, atau ketik kode:</p>
                    <div class="code-boxes" data-code aria-label="Kode sesi {{ implode(' ', str_split($session->code)) }}">@foreach (str_split($session->code) as $ch)<span>{{ $ch }}</span>@endforeach</div>
                    <div class="meter" aria-hidden="true"><i data-qr-meter></i></div>
                    <p class="big"><strong class="num" data-present>{{ $records->count() }}</strong> dari {{ $total }} siswa tercatat</p>
                    <p class="error" data-offline hidden>Koneksi ke server terputus. QR di layar mungkin sudah tidak berlaku.</p>
                </div>
            </div>
            <div class="pad row between">
                <div class="row"><button type="button" class="btn small" data-fullscreen><x-icon name="maximize" size="18" />Layar penuh</button>
                <x-action :to="route('teacher.attendance.code', $session)" icon="refresh" kind="small" confirm="Buat kode dan QR baru? Yang lama langsung tidak berlaku.">Ganti kode</x-action></div>
                <x-action :to="route('teacher.attendance.close', $session)" kind="primary small" confirm="Akhiri sesi sekarang? Siswa tidak bisa absen sendiri lagi.">Akhiri sesi</x-action>
            </div>
        </section>
        @elseif ($state === 'dijadwalkan')
            <div class="note"><x-icon name="clock" /><div>QR dan kode muncul otomatis pukul {{ jam($session->starts_at) }}.</div></div>
        @endif

        <section class="stack">
            @if ($state !== 'dijadwalkan')
            <div class="sheet tally" data-tally>
                @foreach (\App\Models\AttendanceRecord::STATUSES as $k => $label)<div><b data-count="{{ $k }}">{{ $counts[$k] ?? 0 }}</b><span>{{ $label }}</span></div>@endforeach
                <div><b data-count="none">{{ $missing }}</b><span>Belum tercatat</span></div>
            </div>
            @endif
            @if ($state === 'selesai' && $missing > 0)
                <div class="note warn"><x-icon name="alert" /><div class="stack-s"><strong>{{ $missing }} siswa belum punya status.</strong><p>Catat izin atau sakit untuk siswa yang sudah memberi kabar, lalu tandai sisanya alpa.</p>
                    <x-action :to="route('teacher.attendance.rest', $session)" kind="small" confirm="Tandai {{ $missing }} siswa yang belum tercatat sebagai alpa?">Tandai sisanya alpa</x-action></div></div>
            @endif
            <div class="sheet">
                <header><h2>Daftar siswa</h2><label class="row small"><span class="sr">Tampilkan</span><select class="input" data-roster-filter><option value="">Semua siswa</option><option value="none">Belum tercatat</option>@foreach (\App\Models\AttendanceRecord::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label></header>
                <ul class="lines" data-roster>
                    @forelse ($roster as $s)
                        @php $r = $records->get($s->id); @endphp
                        <li class="line" data-student="{{ $s->id }}" data-status="{{ $r?->status ?? 'none' }}">
                            <div class="row"><x-mark :status="$r?->status" /><div><div class="strong">{{ $s->user->name }}</div><div class="sub" data-info>{{ $r ? ($r->checked_in_at ? 'Pukul '.jam($r->checked_in_at) : '').($r->is_corrected ? ' (dikoreksi)' : ($r->method === 'manual' ? ' dicatat manual' : '')) : 'Belum tercatat' }}</div>
                                @if ($r?->note)<div class="sub">{{ $r->note }}</div>@endif</div></div>
                            <button type="button" class="link-btn" data-open="ubah-status" data-edit="{{ route('teacher.attendance.record', [$session, $s]) }}" data-name="{{ $s->user->name }}" data-current="{{ $r?->status }}">{{ $r ? 'Ubah' : 'Catat' }}<span class="sr"> kehadiran {{ $s->user->name }}</span></button>
                        </li>
                    @empty<li><x-empty title="Belum ada siswa di kelas ini" /></li>@endforelse
                </ul>
            </div>
            @if ($history->isNotEmpty())
            <details class="sheet pad"><summary>Riwayat perubahan ({{ $history->flatten()->count() }})</summary>
                <ul class="stack">@foreach ($history->flatten()->sortByDesc('id') as $log)<li><strong>{{ $log->summary }}</strong><div class="muted small">{{ $log->actor_name }}, {{ tgl_jam($log->created_at) }}. Alasan: {{ $log->reason }}</div></li>@endforeach</ul>
            </details>
            @endif
        </section>
    </div>

    <x-dialog id="ubah-status" title="Kehadiran siswa">
        <form method="post" action="" class="stack" data-edit-form>
            @csrf @method('put')
            <p class="strong" data-edit-name></p>
            <fieldset class="stack-s"><legend class="label">Status</legend>
                <div class="row">@foreach (\App\Models\AttendanceRecord::STATUSES as $k => $l)<label class="row"><input type="radio" name="status" value="{{ $k }}" required> {{ $l }}</label>@endforeach</div></fieldset>
            <x-field name="reason" label="Alasan" hint="Contoh: surat dokter, izin orang tua, ponsel rusak. Tersimpan di riwayat perubahan." minlength="3" maxlength="300" required />
            <div><button class="btn primary">Simpan status</button></div>
        </form>
    </x-dialog>
</x-layouts.app>
