@php $plain = $plain ?? false; @endphp
<a href="{{ $plain ? route('landing') : (auth()->check() ? route(auth()->user()->homeRoute()) : route('landing')) }}" class="logo">
    <svg viewBox="0 0 32 32" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 27C4 14 12 5 27 5c1 14-8 22-20 22Z"/><path d="M5 27C11 19 17 13 23 9"/></svg>
    <span>FreshCycle</span>@if(! $plain && auth()->check() && auth()->user()->isAdmin())<em class="tag-admin">Admin</em>@endif
</a>
