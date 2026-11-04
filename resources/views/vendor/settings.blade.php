@extends('layouts.app')
@section('title', 'Settings')
@section('content')
    <div class="tabs">
        <a class="tab active" href="{{ route('vendor.settings') }}">Settings</a>
        <a class="tab" href="{{ route('vendor.support') }}">My Support Requests @if ($newReplies)<span class="badge-inline">{{ $newReplies }}</span>@endif</a>
    </div>
    <div class="page-head"><h1>Settings</h1></div>

    <form method="POST" action="{{ route('vendor.settings.update') }}">
        @csrf @method('PUT')
        @if ($errors->any() && ! old('_modal'))<div class="alert-error">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        <div class="set-box">
            <h3>Spoilage Alert Thresholds</h3>
            <div class="set-row first"><span>Warn when days left is at or below</span><input class="num-pill" type="number" name="warn_days" min="1" max="14" value="{{ old('warn_days', $user->warn_days) }}"></div>
            <div class="set-row"><span>Mark as critical when days left is at or below</span><input class="num-pill" type="number" name="critical_days" min="0" max="14" value="{{ old('critical_days', $user->critical_days) }}"></div>
            <p class="small muted" style="margin-top:10px;line-height:1.6">Fruit with <b id="hWarn">{{ $user->warn_days }}</b> day(s) or less left is marked <b>High</b> risk. Fruit with <b id="hCrit">{{ $user->critical_days }}</b> day(s) or less left is marked <b>Critical</b>, and you get a bell alert. Right now your stock has <b>{{ $levels['Critical'] }}</b> Critical, <b>{{ $levels['High'] }}</b> High, <b>{{ $levels['Moderate'] }}</b> Moderate and <b>{{ $levels['Low'] }}</b> Low batches.</p>
        </div>
        <div class="set-box">
            <h3>Notifications</h3>
            <div class="set-row first"><span>Spoilage alerts</span><label class="switch"><input type="checkbox" name="notify_spoilage" value="1" @checked($user->notify_spoilage)><span></span></label></div>
            <div class="set-row"><span>Daily sales summary</span><label class="switch"><input type="checkbox" name="notify_sales" value="1" @checked($user->notify_sales)><span></span></label></div>
            <div class="set-row"><span>Weekly waste report</span><label class="switch"><input type="checkbox" name="notify_waste" value="1" @checked($user->notify_waste)><span></span></label></div>
        </div>
        <button class="btn btn-primary" type="submit" style="margin-bottom:18px">Save settings</button>
    </form>

    <div class="set-box">
        <h3>Help &amp; Support</h3>
        <div class="set-row first"><span>Having a problem with the system?</span><button class="btn-pill" data-open="contactModal">Contact Support</button></div>
        <div class="set-row"><span>My support requests @if ($newReplies)<span class="badge-inline">{{ $newReplies }} {{ $newReplies === 1 ? 'reply' : 'replies' }}</span>@endif</span><a href="{{ route('vendor.support') }}" style="color:#E8620A">View →</a></div>
    </div>

    <div class="set-box">
        <h3>Security</h3>
        <div class="set-row first"><span>Password</span><button class="btn-pill" data-open="passwordModal">Change password</button></div>
    </div>

    <div class="set-box" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
        <div><h3 style="margin:0">Delete account</h3><span class="small">Permanently remove your stall data</span></div>
        <button class="btn btn-danger" data-open="deleteModal">Delete</button>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var w = document.querySelector('[name=warn_days]'), c = document.querySelector('[name=critical_days]');
            if (!w || !c) return;
            function show() { document.getElementById('hWarn').textContent = w.value || '0'; document.getElementById('hCrit').textContent = c.value || '0'; }
            w.addEventListener('input', show); c.addEventListener('input', show);
        });
    </script>
@endsection

@section('modals')
    <div class="modal-overlay" id="contactModal">
        <div class="modal">
            <h3>Contact Support</h3>
            <p class="sub muted">Tell the admin about your problem.</p>
            @include('partials.errors', ['modal' => 'contactModal'])
            <form method="POST" action="{{ route('vendor.support.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="contactModal">
                <label>Problem type</label>
                <select class="input" name="category">@foreach ($categories as $c)<option @selected(old('category') === $c)>{{ $c }}</option>@endforeach</select>
                <label>Subject</label>
                <input class="input" name="subject" maxlength="80" value="{{ old('subject') }}" placeholder="e.g. Wrong shelf life shown" required>
                <label>Message</label>
                <textarea class="input" name="message" placeholder="Describe what happened…" required>{{ old('message') }}</textarea>
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Send request</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="passwordModal">
        <div class="modal">
            <h3>Change password</h3>
            @include('partials.errors', ['modal' => 'passwordModal'])
            <form method="POST" action="{{ route('vendor.password.update') }}">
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

    <div class="modal-overlay" id="deleteModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <h3>Delete your account?</h3>
            <p>This permanently deletes your stall's inventory, sales, and waste records. This cannot be undone.</p>
            @include('partials.errors', ['modal' => 'deleteModal'])
            <form method="POST" action="{{ route('vendor.account.destroy') }}">
                @csrf @method('DELETE')
                <input type="hidden" name="_modal" value="deleteModal">
                <label style="text-align:left">Enter your password to confirm</label>
                <input class="input" type="password" name="password" required autocomplete="current-password">
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Delete account</button>
                </div>
            </form>
        </div>
    </div>
@endsection
