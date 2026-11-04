@extends('layouts.app')
@section('title', 'Settings')
@section('content')
    <div class="page-head"><h1>Settings</h1></div>
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf @method('PUT')
        @if ($errors->any() && ! old('_modal'))<div class="alert-error">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        <div class="set-box">
            <h3>Default Alert Thresholds</h3>
            <div class="small muted">Starting values for new vendors. Vendors can change their own later.</div>
            <div class="set-row"><span>Warn when shelf life is below (days)</span><input class="num-pill" type="number" name="default_warn_days" min="1" max="14" value="{{ old('default_warn_days', $warn) }}"></div>
            <div class="set-row"><span>Mark as critical when below (days)</span><input class="num-pill" type="number" name="default_critical_days" min="0" max="14" value="{{ old('default_critical_days', $critical) }}"></div>
        </div>
        <div class="set-box">
            <h3>Registration</h3>
            <div class="set-row first"><span>Require admin approval for new vendors</span><label class="switch"><input type="checkbox" name="require_approval" value="1" @checked($approval)><span></span></label></div>
        </div>
        <div class="set-box">
            <h3>Notifications</h3>
            <div class="set-row first"><span>New vendor registrations</span><label class="switch"><input type="checkbox" name="admin_notify_registrations" value="1" @checked($nReg)><span></span></label></div>
            <div class="set-row"><span>New support requests</span><label class="switch"><input type="checkbox" name="admin_notify_support" value="1" @checked($nSupport)><span></span></label></div>
            <div class="set-row"><span>Weekly platform report</span><label class="switch"><input type="checkbox" name="admin_notify_weekly" value="1" @checked($nWeekly)><span></span></label></div>
        </div>
        <button class="btn btn-primary" type="submit" style="margin-bottom:18px">Save settings</button>
    </form>
    <div class="set-box">
        <h3>Security</h3>
        <div class="set-row first"><span>Password</span><button class="btn-pill" data-open="passwordModal">Change password</button></div>
    </div>
@endsection

@section('modals')
    <div class="modal-overlay" id="passwordModal">
        <div class="modal">
            <h3>Change password</h3>
            @include('partials.errors', ['modal' => 'passwordModal'])
            <form method="POST" action="{{ route('admin.password.update') }}">
                @csrf
                <input type="hidden" name="_modal" value="passwordModal">
                <label>Current password</label><input class="input" type="password" name="current_password" required autocomplete="current-password">
                <label>New password</label><input class="input" type="password" name="password" required autocomplete="new-password">
                <label>Confirm new password</label><input class="input" type="password" name="password_confirmation" required autocomplete="new-password">
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save password</button>
                </div>
            </form>
        </div>
    </div>
@endsection
