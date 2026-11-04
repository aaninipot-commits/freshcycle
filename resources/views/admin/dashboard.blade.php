@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
    <div class="page-head"><div><h1>Admin Dashboard</h1><p class="muted">Overview of all registered fruit stalls.</p></div></div>
    <div class="stats">
        <a class="stat s-orange plain" href="{{ route('admin.vendors.index') }}"><div class="top" style="justify-content:center">Total Vendors</div><div class="num">{{ $total }}</div><div class="cap">registered stalls</div></a>
        <a class="stat s-gold plain" href="{{ route('admin.vendors.index', ['status' => 'pending']) }}"><div class="top" style="justify-content:center">Pending Approval</div><div class="num">{{ $pending }}</div><div class="cap">awaiting review</div></a>
        <a class="stat s-coral plain" href="{{ route('admin.support') }}"><div class="top" style="justify-content:center">Open Requests</div><div class="num">{{ $open }}</div><div class="cap">need a reply</div></a>
        <a class="stat s-red plain" href="{{ route('admin.vendors.index', ['status' => 'suspended']) }}"><div class="top" style="justify-content:center">Suspended</div><div class="num">{{ $suspended }}</div><div class="cap">accounts</div></a>
    </div>
    <div class="rep-grid" style="grid-template-columns:1fr 1fr">
        <div class="card">
            <div class="page-head" style="margin-bottom:6px"><h2 class="sec" style="margin:0">Recent registrations</h2><a class="btn-pill sm" href="{{ route('admin.vendors.index') }}">View All <i class="bi bi-arrow-right"></i></a></div>
            @forelse ($recent as $v)
                <a class="set-row {{ $loop->first ? 'first' : '' }}" style="border-color:#eee" href="{{ route('admin.vendors.show', $v) }}"><span>{{ $v->stall_name }}</span><span class="pill st-{{ $v->status }}">{{ ucfirst($v->status) }}</span></a>
            @empty
                <div class="empty">No vendors have registered yet.</div>
            @endforelse
        </div>
        <div class="card">
            <div class="page-head" style="margin-bottom:6px"><h2 class="sec" style="margin:0">Latest support requests</h2><a class="btn-pill sm" href="{{ route('admin.support') }}">View All <i class="bi bi-arrow-right"></i></a></div>
            @forelse ($requests as $r)
                <a class="set-row {{ $loop->first ? 'first' : '' }}" style="border-color:#eee" href="{{ route('admin.support', ['id' => $r->id]) }}"><span>{{ $r->subject }}</span><span class="pill st-{{ $r->status }}">{{ $r->statusLabel() }}</span></a>
            @empty
                <div class="empty">No support requests yet.</div>
            @endforelse
        </div>
    </div>
@endsection
