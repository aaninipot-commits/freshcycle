@extends('layouts.guest')
@section('title', 'Forgot password')
@section('close', '1')
@section('content')
    <div class="auth-logo">FreshCycle</div>
    <div class="auth-sub">Forgot your password?</div>
    <p class="muted small center" style="margin-bottom:6px">Enter your email and we will send you a link to choose a new password.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email')<div class="field-error">{{ $message }}</div>@enderror
        <button class="btn btn-primary btn-block" type="submit" style="margin-top:18px">Send reset link</button>
    </form>
    <div class="auth-foot"><a href="{{ route('login') }}">Back to log in</a></div>
@endsection
