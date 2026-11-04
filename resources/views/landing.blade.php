<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FreshCycle · Fruit Spoilage Risk Monitoring &amp; Food Waste Reduction System</title>
    @include('partials.head')
</head>
<body>
@php $hasImage = file_exists(public_path('images/hero.jpg')); @endphp
<div class="land-wrap">
    <div class="land-bar">
        @include('partials.logo', ['plain' => true])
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
</body>
</html>
