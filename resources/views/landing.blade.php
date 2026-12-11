<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FreshCycle · Fruit Spoilage Risk Monitoring &amp; Food Waste Reduction System</title>
    @include('partials.head')
</head>
<body data-open-modal="{{ old('_modal') ?: (request('contact') ? 'contactModal' : '') }}">
@php $hasImage = file_exists(public_path('images/hero.jpg')); @endphp
<div class="land-wrap">
    <div class="land-bar">
        @include('partials.logo', ['plain' => true])
        <button type="button" class="land-help" data-open="contactModal"><i class="bi bi-headset"></i> Contact Support</button>
    </div>
    <main class="land-main">
        @include('partials.flash')
        <section class="hero">
            <div>
                <h1>Fruit Spoilage Risk Monitoring <em>&amp; Food Waste Reduction System</em></h1>
                <p>FreshCycle helps fruit stall owners monitor their inventory, track spoilage risks, reduce waste, and make better selling and restocking decisions — all in one place.</p>
                <div class="cta">
                    <a class="btn-green-pill" href="{{ auth()->check() ? route(auth()->user()->homeRoute()) : route('login') }}"><i class="bi bi-person"></i> Log In</a>
                    <a class="btn-white-pill" href="{{ route('register') }}">Get Started <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
            <div class="hero-img">
                @if ($hasImage)
                    <img src="{{ asset('images/hero.jpg') }}" alt="A fruit stall with fresh mangoes, apples, oranges and bananas">
                @else
                    <div class="hero-fallback" aria-hidden="true">
                        <div class="board">Fresh Fruits · Better Tomorrow</div>
                        <span>🥭</span><span>🍎</span><span>🍊</span><span>🍌</span>
                        <span>🍇</span><span>🍓</span><span>🍐</span><span>🍋</span>
                    </div>
                @endif
            </div>
        </section>
        <section class="features">
            <div class="feature"><div class="fi" style="background:#E3F0FF;color:#2f6fd0"><i class="bi bi-layers"></i></div><b>Track Inventory</b><span class="muted">Keep a clear record of your fruits, quantities in kilograms, and shelf life.</span></div>
            <div class="feature"><div class="fi" style="background:#FFF1CF;color:#d98a00"><i class="bi bi-bell"></i></div><b>Get Spoilage Alerts</b><span class="muted">Be notified before fruits reach their limit.</span></div>
            <div class="feature"><div class="fi" style="background:#DDF5E3;color:#1d8a4a"><i class="bi bi-trash3"></i></div><b>Reduce Waste</b><span class="muted">Monitor what's at risk, track waste, and save more profit.</span></div>
        </section>
    </main>
    <div class="land-foot">— Good fruit management today, a fresher tomorrow. —</div>
</div>

<div class="modal-overlay" id="contactModal">
    <div class="modal">
        <h3>Contact Support</h3>
        <p class="sub muted">Can't log in or forgot your password? Send a message to the admin.</p>
        @include('partials.errors', ['modal' => 'contactModal'])
        <form method="POST" action="{{ route('contact.store') }}">
            @csrf
            <input type="hidden" name="_modal" value="contactModal">
            <label>Your name</label>
            <input class="input" name="name" value="{{ old('name') }}" required>
            <label>Your email</label>
            <input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="The email you registered with" required>
            <label>Problem</label>
            <select class="input" name="category">
                @foreach (\App\Http\Controllers\ContactController::CATEGORIES as $c)<option @selected(old('category') === $c)>{{ $c }}</option>@endforeach
            </select>
            <label>Message</label>
            <textarea class="input" name="message" placeholder="Describe your problem…" required>{{ old('message') }}</textarea>
            <div class="actions">
                <button type="button" class="btn btn-outline" data-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Send message</button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
