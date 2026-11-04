@extends('layouts.app')
@section('title', 'My Support Requests')
@section('content')
    <div class="tabs">
        <a class="tab" href="{{ route('vendor.settings') }}">Settings</a>
        <a class="tab active" href="{{ route('vendor.support') }}">My Support Requests</a>
    </div>
    <div class="card">
        <div class="page-head">
            <div><h1>My Support Requests</h1><p class="muted">Your problems and the admin's replies.</p></div>
            <button class="btn btn-orange" data-open="contactModal"><i class="bi bi-plus-lg"></i> New Request</button>
        </div>
        @forelse ($requests as $r)
            <div class="thread">
                <div data-live="thread-{{ $r->id }}">
                    <div class="head"><b>{{ $r->subject }}</b><span class="pill st-{{ $r->status }}">{{ $r->statusLabel() }}</span></div>
                    <div class="muted small">Sent {{ $r->created_at->format('M j') }} · {{ $r->category }}</div>
                    @foreach ($r->messages as $m)
                        <div class="msg {{ $m->is_admin ? 'admin' : 'me' }}">
                            @if ($m->is_admin)<b>Admin:</b> @endif{{ $m->body }}
                            <small>{{ $m->created_at->format('M j · g:i A') }}</small>
                        </div>
                    @endforeach
                </div>
                @if ($r->status !== 'resolved')
                    <form class="reply-form" method="POST" action="{{ route('vendor.support.reply', $r) }}">
                        @csrf
                        <input class="input" name="body" placeholder="Write a message…" required>
                        <button class="btn btn-orange" type="submit">Send</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="empty">You have not sent any requests. Use <b>New Request</b> if you need help from the admin.</div>
        @endforelse
    </div>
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
@endsection
