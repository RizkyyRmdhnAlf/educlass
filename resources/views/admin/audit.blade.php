<x-layouts.app title="Log audit">
    <header class="page-head"><h1>Log audit</h1><p class="muted">Tindakan administratif dan koreksi penting. Tidak bisa diubah dari aplikasi.</p></header>
    <form class="filters" method="get"><x-field name="cari" label="Cari" type="search" :value="request('cari')" /><x-field name="jenis" label="Jenis" :value="request('jenis')" :options="$groups->mapWithKeys(fn ($g) => [$g => ucfirst(str_replace('_', ' ', $g))])"><option value="">Semua jenis</option></x-field><button class="btn">Terapkan</button></form>
    <section class="sheet"><div class="scroll" tabindex="0" role="region" aria-label="Tabel, bisa digeser ke samping"><table><thead><tr><th>Waktu</th><th>Pelaku</th><th>Tindakan</th><th>Rincian</th></tr></thead><tbody>
        @forelse ($logs as $l)<tr><td class="nowrap num">{{ $l->created_at->format('d/m/Y H.i.s') }}</td><td>{{ $l->actor_name }}</td><td>{{ $l->summary }}</td><td class="small">@if($l->reason)Alasan: {{ $l->reason }}<br>@endif @foreach ($l->changes ?? [] as $k => $v)<span class="muted">{{ $k }}:</span> {{ is_array($v) ? (json_encode($v[0] ?? null, JSON_UNESCAPED_UNICODE).' menjadi '.json_encode($v[1] ?? null, JSON_UNESCAPED_UNICODE)) : $v }}<br>@endforeach</td></tr>
        @empty<tr><td colspan="4"><x-empty title="Tidak ada catatan" /></td></tr>@endforelse</tbody></table></div>{{ $logs->links() }}</section>
</x-layouts.app>
