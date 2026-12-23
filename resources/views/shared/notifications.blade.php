<x-layouts.app title="Notifikasi">
    <header class="page-head"><div class="row between"><h1>Notifikasi</h1>
        @if ($items->contains(fn ($i) => ! $i->read_at))<x-action :to="route('notifications.read')" icon="check" kind="small">Tandai semua dibaca</x-action>@endif
    </div></header>
    <section class="sheet">
        <ul class="lines">
        @forelse ($items as $item)
            <li><a class="line" href="{{ route('notifications.open', $item->id) }}">
                <div><div class="title">{{ $item->title }}</div>@if($item->body)<div class="sub">{{ Str::limit($item->body, 160) }}</div>@endif<div class="sub">{{ tgl_jam($item->created_at) }}</div></div>
                @unless($item->read_at)<span class="chip ink">Baru</span>@endunless
            </a></li>
        @empty
            <li><x-empty title="Belum ada notifikasi">Pemberitahuan tentang absensi, tugas, ujian, dan nilai muncul di sini.</x-empty></li>
        @endforelse
        </ul>
        {{ $items->links() }}
    </section>
</x-layouts.app>
