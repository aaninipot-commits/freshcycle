<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'FreshCycle') · FreshCycle</title>
    @include('partials.head')
</head>
<body class="guest @yield('guest_class')">
    <div class="auth-card">
        @hasSection('close')<a class="x" href="{{ route('landing') }}" aria-label="Close">&times;</a>@endif
        @include('partials.flash')
        @yield('content')
    </div>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
