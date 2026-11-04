@extends('layouts.guest')
@section('title', 'Admin sign in')
@section('guest_class', 'admin-guest')
@section('close', '1')
@section('content')
    <div class="auth-logo">FreshCycle <span class="tag-admin" style="background:var(--orange);color:#fff;vertical-align:middle">Admin</span></div>
    <div class="auth-sub">Admin sign in</div>
    <form method="POST" action="{{ route('admin.login.submit') }}">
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
        <button class="btn btn-primary btn-block" type="submit">Sign in</button>
    </form>
    <div class="auth-foot muted">Admin accounts are created by the system owner.</div>
@endsection
