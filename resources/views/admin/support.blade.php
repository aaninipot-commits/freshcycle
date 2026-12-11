@extends('layouts.app')
@section('title', 'Support Requests')
@section('content')
    <div class="page-head"><div><h1>Support Requests</h1><p class="muted">Problems reported by vendors. New messages appear here automatically.</p></div></div>
    <div class="tabs">
        <a class="tab {{ $tab === 'open' ? 'active' : '' }}" href="{{ route('admin.support') }}">Open ({{ $openCount }})</a>
        <a class="tab {{ $tab === 'resolved' ? 'active' : '' }}" href="{{ route('admin.support', ['tab' => 'resolved']) }}">Resolved</a>
        <a class="tab" href="{{ route('admin.support.visitors') }}">Visitor messages ({{ \App\Models\ContactMessage::where('status', 'new')->count() }})</a>
    </div>
    <div class="split">
        <div class="card" style="padding:14px" data-live="list">
            @forelse ($list as $r)
                <a class="list-item {{ $selected && $selected->id === $r->id ? 'active' : '' }}" href="{{ route('admin.support', ['id' => $r->id] + ($tab === 'resolved' ? ['tab' => 'resolved'] : [])) }}">
                    <div class="r1"><span>{{ $r->subject }}</span><span class="pill st-{{ $r->status }}">{{ $r->statusLabel() }}</span></div>
                    <div class="r2">{{ $r->user->stall_name }} · {{ $r->updated_at->format('M j · g:i A') }}</div>
                </a>
            @empty
                <div class="empty">{{ $tab === 'open' ? 'No open requests. Nice work.' : 'No resolved requests yet.' }}</div>
            @endforelse
        </div>
        <div class="card">
            @if ($selected)
                <div data-live="thread">
                    <div class="page-head" style="margin-bottom:6px"><div><h2 class="sec" style="margin:0">{{ $selected->subject }}</h2><div class="muted small">From {{ $selected->user->stall_name }} · {{ $selected->category }}</div></div><span class="pill st-{{ $selected->status }}">{{ $selected->statusLabel() }}</span></div>
                    @foreach ($selected->messages as $m)
                        <div class="{{ $m->is_admin ? 'msg me' : 'bubble-in' }}" @if($m->is_admin) style="background:#FFC288" @endif>
                            @if ($m->is_admin)<b>You:</b> @endif{{ $m->body }}
                            <small class="muted" style="display:block;font-size:13px;margin-top:3px">{{ $m->created_at->format('M j · g:i A') }}</small>
                        </div>
                    @endforeach
                </div>
                @if ($selected->status !== 'resolved')
                    <form method="POST" action="{{ route('admin.support.reply', $selected) }}">
                        @csrf
                        @error('body')<div class="field-error">{{ $message }}</div>@enderror
                        <textarea class="input" name="body" placeholder="Write a reply…" required></textarea>
                        <div style="display:flex;gap:10px;margin-top:10px">
                            <button class="btn btn-orange" type="submit">Send reply</button>
                            <button class="btn-pill" type="submit" formaction="{{ route('admin.support.resolve', $selected) }}" formnovalidate>Mark as resolved</button>
                        </div>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.support.reopen', $selected) }}">@csrf<button class="btn btn-outline" type="submit">Reopen request</button></form>
                @endif
            @else
                <div class="empty">Select a request to read it.</div>
            @endif
        </div>
    </div>
@endsection
