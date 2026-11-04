@foreach (['success' => 'bi-check-circle-fill', 'error' => 'bi-exclamation-circle-fill'] as $key => $icon)
    @if (session($key))
        <div class="flash {{ $key }}"><i class="bi {{ $icon }}"></i><span>{{ session($key) }}</span></div>
    @endif
@endforeach
@if (session('banner'))
    @php [$bannerType, $bannerText] = session('banner'); @endphp
    <div class="flash {{ $bannerType }}"><i class="bi {{ $bannerType === 'success' ? 'bi-check-circle-fill' : ($bannerType === 'info' ? 'bi-info-circle-fill' : 'bi-exclamation-circle-fill') }}"></i><span>{{ $bannerText }}</span></div>
@endif
