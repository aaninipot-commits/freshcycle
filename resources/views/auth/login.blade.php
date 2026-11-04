@extends('layouts.guest')
@section('title', 'Log in')
@section('close', '1')
@section('content')
    <div class="auth-logo">FreshCycle</div>
    <div class="auth-sub">Log in to your stall</div>
    <form method="POST" action="{{ route('login.submit') }}">
        @csrf
        <label for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly')">
        @error('email')<div class="field-error">{{ $message }}</div>@enderror
        <label for="password">Password</label>
        <div class="pw-wrap">
            <input class="input" id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')">
            <button type="button" aria-label="Show or hide password"><i class="bi bi-eye-slash"></i></button>
        </div>
        <div class="auth-row">
            <label><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
            <a href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Log in</button>
    </form>
    <div class="auth-foot">No account? <a href="{{ route('register') }}">Create one</a></div>
    <div class="auth-foot" style="margin-top:8px"><a href="{{ route('admin.login') }}">Admin? Sign in here</a></div>
@endsection
