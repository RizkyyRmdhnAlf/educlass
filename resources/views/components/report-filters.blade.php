@props(['f', 'classes', 'subjects', 'csv' => false, 'dates' => true])
<form class="filters" method="get">
    <x-field name="kelas" label="Kelas" :value="$f['kelas']" :options="$classes->pluck('name', 'id')"><option value="">Semua kelas</option></x-field>
    <x-field name="mapel" label="Mapel" :value="$f['mapel']" :options="$subjects->pluck('name', 'id')"><option value="">Semua mapel</option></x-field>
    @if ($dates)<x-field name="dari" label="Dari" type="date" :value="$f['from']->toDateString()" /><x-field name="sampai" label="Sampai" type="date" :value="$f['to']->toDateString()" />@endif
    <button class="btn">Terapkan</button>@if($csv)<button class="btn" name="unduh" value="csv"><x-icon name="download" size="18" />Unduh CSV</button>@endif
</form>
