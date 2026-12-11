@php $tp = session()->pull('temp_password'); @endphp
@if ($tp)
    <div class="tempbox">
        <div class="tb-ok"><i class="bi bi-check-circle-fill"></i> {{ $tp['title'] ?? 'Temporary password for' }} <b>{{ $tp['name'] ?? '' }}</b></div>
        <div class="tb-label">Temporary password</div>
        <div class="tb-row">
            <code id="tempPw">{{ $tp['password'] ?? '' }}</code>
            <button type="button" class="btn-pill" data-copy="#tempPw"><i class="bi bi-clipboard"></i> Copy</button>
        </div>
        @php $sent = $tp['mail']['sent'] ?? false; @endphp
        <div class="tb-mail {{ $sent ? 'ok' : 'warn' }}"><i class="bi {{ $sent ? 'bi-envelope-check-fill' : 'bi-exclamation-triangle-fill' }}"></i><span>{{ $tp['mail']['text'] ?? '' }}</span></div>
        <div class="tb-note">The vendor must choose a new password at the next login. This box is shown only once, so copy the password now.</div>
    </div>
@endif
@foreach (['success' => 'bi-check-circle-fill', 'error' => 'bi-exclamation-circle-fill'] as $key => $icon)
    @if (session($key))
        <div class="flash {{ $key }}"><i class="bi {{ $icon }}"></i><span>{{ session($key) }}</span></div>
    @endif
@endforeach
@if (session('banner'))
    @php [$bannerType, $bannerText] = session('banner'); @endphp
    <div class="flash {{ $bannerType }}"><i class="bi {{ $bannerType === 'success' ? 'bi-check-circle-fill' : ($bannerType === 'info' ? 'bi-info-circle-fill' : 'bi-exclamation-circle-fill') }}"></i><span>{{ $bannerText }}</span></div>
@endif