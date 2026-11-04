@extends('layouts.guest')
@section('title', 'Choose a new password')
@section('content')
    <div class="auth-logo">FreshCycle</div>
    <div class="auth-sub">Choose a new password</div>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email', $email) }}" required>
        @error('email')<div class="field-error">{{ $message }}</div>@enderror
        <label for="password">New password</label>
        <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
        @error('password')<div class="field-error">{{ $message }}</div>@enderror
        <label for="password_confirmation">Confirm new password</label>
        <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        <button class="btn btn-primary btn-block" type="submit" style="margin-top:18px">Update password</button>
    </form>
@endsection
