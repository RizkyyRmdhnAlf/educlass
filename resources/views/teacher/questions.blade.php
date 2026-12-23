<x-layouts.app title="Bank soal">
    <header class="page-head"><div class="row between"><h1>Bank soal</h1>@if ($subjects->isNotEmpty())<div class="row"><a class="btn" href="{{ route('teacher.questions.create', ['jenis' => 'esai', 'mapel' => request('mapel')]) }}"><x-icon name="plus" />Esai</a><a class="btn primary" href="{{ route('teacher.questions.create', ['mapel' => request('mapel')]) }}"><x-icon name="plus" />Pilihan ganda</a></div>@endif</div></header>
    <form class="filters" method="get">
        <x-field name="cari" label="Cari" type="search" :value="request('cari')" />
        <x-field name="mapel" label="Mapel" :value="request('mapel')" :options="$subjects->pluck('name', 'id')"><option value="">Semua mapel</option></x-field>
        <x-field name="jenis" label="Jenis" :value="request('jenis')" :options="\App\Models\Question::TYPES"><option value="">Semua jenis</option></x-field>
        <button class="btn">Terapkan</button>
    </form>
    <section class="sheet"><ul class="lines">
        @forelse ($questions as $q)
            <li class="line"><div class="stack-s"><a class="strong" href="{{ route('teacher.questions.edit', $q) }}">{{ Str::limit($q->body, 180) }}</a>
                <div class="sub">{{ $q->subject->name }}{{ $q->topic ? ', '.$q->topic : '' }}. {{ \App\Models\Question::TYPES[$q->type] }}, {{ angka($q->points) }} poin{{ $q->image_path ? ', bergambar' : '' }}</div></div>
                <x-action :to="route('teacher.questions.destroy', $q)" method="delete" confirm="Hapus soal ini dari bank? Ujian yang sudah memakainya tidak berubah." kind="link danger">Hapus</x-action></li>
        @empty<li><x-empty title="{{ request()->hasAny(['cari', 'mapel', 'jenis']) ? 'Tidak ada soal yang cocok' : 'Bank soal masih kosong' }}">{{ $subjects->isEmpty() ? 'Kamu belum punya penugasan mapel. Hubungi admin sekolah.' : 'Soal yang kamu simpan di sini bisa dipakai di banyak ujian.' }}</x-empty></li>@endforelse
    </ul>{{ $questions->links() }}</section>
</x-layouts.app>
