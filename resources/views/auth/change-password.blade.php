@extends('layouts.guest')
@section('title', 'Choose a new password')
@section('content')
    <div class="auth-logo">FreshCycle</div>
    <div class="auth-sub">Choose a new password</div>
    <p class="muted small center" style="margin-bottom:6px">The admin gave you a temporary password. Please set your own before you continue.</p>
    <form method="POST" action="{{ route('password.force.update') }}">
        @csrf
        <label for="password">New password <span class="muted small">(at least 8 characters)</span></label>
        <input class="input" id="password" type="password" name="password" required autofocus autocomplete="new-password">
        @error('password')<div class="field-error">{{ $message }}</div>@enderror
        <label for="password_confirmation">Confirm new password</label>
        <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        <button class="btn btn-primary btn-block" type="submit" style="margin-top:18px">Save password</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="auth-foot">@csrf<button class="link-btn" type="submit">Log out</button></form>
@endsection
