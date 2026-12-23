@props(['status' => null, 'title' => null])
@php $label = \App\Models\AttendanceRecord::STATUSES[$status] ?? 'Belum tercatat'; @endphp
<span {{ $attributes->class(['mark', $status]) }} title="{{ $title ? $title.': ' : '' }}{{ $label }}"><span aria-hidden="true">{{ \App\Models\AttendanceRecord::LETTERS[$status] ?? '·' }}</span><span class="sr">{{ $title }} {{ $label }}</span></span>
