<x-layouts.app title="Laporan pembelajaran">
    <header class="page-head"><h1>Laporan pembelajaran</h1><p class="muted">Jumlah materi dan tugas per kelas. Isi jawaban siswa tidak ditampilkan di sini.</p></header>
    <x-report-filters :f="$f" :classes="$classes" :subjects="$subjects" :dates="false" />
    <div class="sheet scroll" tabindex="0" role="region" aria-label="Tabel, bisa digeser ke samping"><table><thead><tr><th>Kelas dan mapel</th><th>Guru</th><th class="n">Siswa</th><th class="n">Materi</th><th class="n">Tugas</th><th class="n">Terkumpul</th><th class="n">Terlambat</th><th class="n">Dinilai</th></tr></thead><tbody>
        @forelse ($rows as $r)<tr><td class="strong">{{ $r['course']->label }}</td><td>{{ $r['course']->teacher->user->name }}</td><td class="n">{{ $r['students'] }}</td><td class="n">{{ $r['course']->materials_count }}</td><td class="n">{{ $r['course']->assignments_count }}</td><td class="n">{{ $r['submitted'] }} dari {{ $r['students'] * $r['course']->assignments_count }}</td><td class="n">{{ $r['late'] }}</td><td class="n">{{ $r['graded'] }}</td></tr>
        @empty<tr><td colspan="8"><x-empty title="Tidak ada data untuk filter ini" /></td></tr>@endforelse</tbody></table></div>
</x-layouts.app>
