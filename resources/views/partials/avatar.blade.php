@php $size = $size ?? ''; @endphp
@if ($u->avatarUrl())<img class="avatar {{ $size }}" src="{{ $u->avatarUrl() }}" alt="{{ $u->name }}">@else<span class="avatar {{ $size }}">{{ $u->initials() }}</span>@endif
