@extends('layouts.guest')
@section('title', 'Register your stall')
@section('close', '1')
@section('content')
    <div class="auth-logo">FreshCycle</div>
    <div class="auth-sub">Register your stall</div>
    <form method="POST" action="{{ route('register.submit') }}">
        @csrf
        <label for="name">Vendor name</label>
        <input class="input" id="name" name="name" value="{{ old('name') }}" placeholder="Mia Cruz" required autocomplete="off">
        @error('name')<div class="field-error">{{ $message }}</div>@enderror
        <label for="stall_name">Stall name</label>
        <input class="input" id="stall_name" name="stall_name" value="{{ old('stall_name') }}" placeholder="Mia's Fruit Stall" required autocomplete="off">
        @error('stall_name')<div class="field-error">{{ $message }}</div>@enderror
        <label for="contact_number">Contact number <span class="muted small">(optional)</span></label>
        <input class="input" id="contact_number" name="contact_number" value="{{ old('contact_number') }}" placeholder="09XX XXX XXXX" autocomplete="off">
        @error('contact_number')<div class="field-error">{{ $message }}</div>@enderror
        <label for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="mia@gmail.com" required autocomplete="off">
        @error('email')<div class="field-error">{{ $message }}</div>@enderror
        <label for="password">Password <span class="muted small">(at least 8 characters)</span></label>
        <div class="pw-wrap">
            <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
            <button type="button" aria-label="Show or hide password"><i class="bi bi-eye-slash"></i></button>
        </div>
        @error('password')<div class="field-error">{{ $message }}</div>@enderror
        <label for="password_confirmation">Confirm password</label>
        <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        <button class="btn btn-primary btn-block" type="submit" style="margin-top:18px">Create Account</button>
    </form>
    <div class="auth-foot">Already have an account? <a href="{{ route('login') }}">Log in</a></div>
@endsection
