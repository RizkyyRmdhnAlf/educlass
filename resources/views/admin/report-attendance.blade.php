<x-layouts.app title="Laporan kehadiran">
    <header class="page-head"><h1>Laporan kehadiran</h1><p class="muted">{{ $f['term']?->name }}</p></header>
    <x-report-filters :f="$f" :classes="$classes" :subjects="$subjects" csv />
    <div class="sheet scroll" tabindex="0" role="region" aria-label="Tabel, bisa digeser ke samping"><table><thead><tr><th>Kelas dan mapel</th><th>Guru</th><th class="n">Sesi</th>@foreach (\App\Models\AttendanceRecord::STATUSES as $l)<th class="n">{{ $l }}</th>@endforeach<th class="n">Kehadiran</th></tr></thead><tbody>
        @forelse ($rows as $r)<tr><td class="strong">{{ $r['course']->label }}</td><td>{{ $r['course']->teacher->user->name }}</td><td class="n">{{ $r['sessions'] }}</td>@foreach ($r['count'] as $n)<td class="n">{{ $n }}</td>@endforeach<td class="n strong">{{ $r['rate'] !== null ? angka($r['rate']).'%' : '–' }}</td></tr>
        @empty<tr><td colspan="9"><x-empty title="Tidak ada data untuk filter ini" /></td></tr>@endforelse</tbody></table></div>
</x-layouts.app>
