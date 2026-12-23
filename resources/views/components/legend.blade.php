<div class="legend">
    @foreach (\App\Models\AttendanceRecord::STATUSES as $k => $label)<span><span class="mark {{ $k }}" aria-hidden="true">{{ \App\Models\AttendanceRecord::LETTERS[$k] }}</span>{{ $label }}</span>@endforeach
</div>
