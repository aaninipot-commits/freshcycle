@extends('layouts.app')
@section('title', 'Visitor Messages')
@section('content')
    <div class="page-head"><div><h1>Support Requests</h1><p class="muted">Problems reported by vendors, and messages sent from the landing page by people who are not logged in.</p></div></div>
    <div class="tabs">
        <a class="tab" href="{{ route('admin.support') }}">Open ({{ $openCount }})</a>
        <a class="tab" href="{{ route('admin.support', ['tab' => 'resolved']) }}">Resolved</a>
        <a class="tab active" href="{{ route('admin.support.visitors') }}">Visitor messages ({{ $newCount }})</a>
    </div>
    <div class="card">
        <div style="margin-bottom:12px">
            <h2 class="sec" style="margin:0 0 2px">Visitor messages</h2>
            <p class="muted small">Sent from the Contact Support form on the landing page. The sender was not logged in, so the system matches the email to an account for you.</p>
        </div>
        @if ($messages->isEmpty())
            <div class="empty">No messages from visitors yet. Messages sent from the landing page's Contact Support form appear here.</div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th class="left">FROM</th><th class="left">MESSAGE</th><th>DATE</th><th>STATUS</th><th>ACTION</th></tr></thead>
                    <tbody>
                    @foreach ($messages as $m)
                        @php
                            $acc = $accounts[strtolower($m->email)] ?? null;
                            $gmail = 'https://mail.google.com/mail/?view=cm&fs=1&to='.rawurlencode($m->email)
                                .'&su='.rawurlencode('Re: FreshCycle support - '.$m->category)
                                .'&body='.rawurlencode("Hello {$m->name},\n\nThank you for contacting FreshCycle support.\n\n");
                        @endphp
                        <tr>
                            <td class="left vm-from">
                                <b>{{ $m->name }}</b>
                                <span class="vm-mail">{{ $m->email }}</span>
                                <span class="pill st-replied">{{ $m->category }}</span>
                                @if ($acc)
                                    <span class="vm-acc"><i class="bi bi-person-check-fill" style="color:#1d6b35"></i> Has an account: <a href="{{ route('admin.vendors.show', $acc) }}" style="color:#E8620A"><b>{{ $acc->stall_name }}</b></a> <span class="pill st-{{ $acc->status }}">{{ ucfirst($acc->status) }}</span></span>
                                @else
                                    <span class="vm-acc muted"><i class="bi bi-person-x"></i> No account with this email</span>
                                @endif
                            </td>
                            <td class="left vm-msg">{{ $m->message }}</td>
                            <td style="white-space:nowrap">{{ $m->created_at->format('M j, Y') }}<br><span class="muted small">{{ $m->created_at->format('g:i A') }}</span></td>
                            <td><span class="pill {{ $m->status === 'new' ? 'st-open' : 'st-resolved' }}">{{ $m->status === 'new' ? 'New' : 'Handled' }}</span></td>
                            <td>
                                <div class="vm-actions">
                                    @if ($acc)
                                        <a class="btn-pill sm" href="{{ route('admin.vendors.show', $acc) }}"><i class="bi bi-person"></i> Open account</a>
                                    @else
                                        <a class="btn-pill sm" href="{{ route('admin.vendors.index', ['q' => $m->email]) }}"><i class="bi bi-search"></i> Find account</a>
                                    @endif
                                    <a class="btn-pill sm" href="{{ $gmail }}" target="_blank" rel="noopener"><i class="bi bi-envelope"></i> Reply</a>
                                    @if ($m->status === 'new')
                                        <form method="POST" action="{{ route('admin.support.visitors.handled', $m) }}">@csrf<button class="btn-pill sm fill" type="submit"><i class="bi bi-check2"></i> Mark handled</button></form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.support.visitors.destroy', $m) }}" onsubmit="return confirm('Delete this message?')">@csrf @method('DELETE')<button class="btn-del sm" type="submit"><i class="bi bi-trash3-fill"></i> Delete</button></form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $messages->links('pagination.fresh') }}
        @endif
    </div>
@endsection