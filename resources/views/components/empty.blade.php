@props(['title'])
<div class="empty"><strong>{{ $title }}</strong>@if(trim($slot))<div class="stack">{{ $slot }}</div>@endif</div>
