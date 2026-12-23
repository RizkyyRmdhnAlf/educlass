<x-layouts.app title="Jadwal dan agenda">
    <header class="page-head"><a class="back" href="{{ route('student.home') }}"><x-icon name="left" size="18" />Beranda</a><h1>Jadwal dan agenda</h1></header>
    <div class="with-aside">
        <section class="stack">
            <h2>Jadwal pelajaran</h2>
            @forelse ($days as $weekday => $slots)
                <div class="sheet">
                    <header><h3>{{ \App\Models\ClassSchedule::DAYS[$weekday] }}</h3>@if($weekday === now()->dayOfWeekIso)<span class="chip">Hari ini</span>@endif</header>
                    <ul class="lines">
                        @foreach ($slots as $slot)
                            <li class="line lead"><span class="num">{{ str_replace(':', '.', $slot->starts) }}–{{ str_replace(':', '.', $slot->ends) }}</span><div><div class="strong">{{ $slot->course->subject->name }}</div><div class="sub">{{ $slot->course->teacher->user->name }}</div></div><span class="muted small">{{ $slot->room }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <div class="sheet"><x-empty title="Jadwal pelajaran belum diisi">Admin sekolah mengisi jadwal di awal semester.</x-empty></div>
            @endforelse
        </section>
        <aside class="stack">
            <h2>Tenggat dan ujian</h2>
            @forelse ($agenda as $date => $items)
                <div class="sheet">
                    <header><h3>{{ \Carbon\Carbon::parse($date)->translatedFormat('l, j F') }}</h3></header>
                    <ul class="lines">
                        @foreach ($items as $i)
                            <li><a class="line" href="{{ $i['url'] }}"><div><div class="title">{{ $i['title'] }}</div><div class="sub">{{ $i['kind'] }} {{ $i['sub'] }}</div></div><span class="num strong">{{ jam($i['at']) }}</span></a></li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <div class="sheet"><x-empty title="Tidak ada tenggat atau ujian mendatang" /></div>
            @endforelse
        </aside>
    </div>
</x-layouts.app>
