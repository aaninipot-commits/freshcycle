@extends('layouts.app')
@section('title', 'Vendor Accounts')
@section('content')
    <div class="card">
        <div class="page-head"><div><h1>Vendor Accounts</h1><p class="muted">Approve, review, and manage registered stalls.</p></div><button class="btn btn-orange" data-open="addVendorModal"><i class="bi bi-plus-lg"></i> Add Vendor</button></div>
        <div class="tabs">
            <a class="tab {{ ! $status ? 'active' : '' }}" href="{{ route('admin.vendors.index', request()->only('q', 'sort')) }}">All ({{ $counts['all'] }})</a>
            <a class="tab {{ $status === 'pending' ? 'active' : '' }}" href="{{ route('admin.vendors.index', ['status' => 'pending'] + request()->only('q', 'sort')) }}">Pending ({{ $counts['pending'] }})</a>
            <a class="tab {{ $status === 'active' ? 'active' : '' }}" href="{{ route('admin.vendors.index', ['status' => 'active'] + request()->only('q', 'sort')) }}">Active ({{ $counts['active'] }})</a>
            <a class="tab {{ $status === 'suspended' ? 'active' : '' }}" href="{{ route('admin.vendors.index', ['status' => 'suspended'] + request()->only('q', 'sort')) }}">Suspended ({{ $counts['suspended'] }})</a>
        </div>
        <form class="filters" method="GET" action="{{ route('admin.vendors.index') }}">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <input class="input grow" type="search" name="q" value="{{ request('q') }}" placeholder="Search stall, vendor, or email">
            <select class="input" name="sort" onchange="this.form.submit()">
                <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest first</option>
                <option value="oldest" @selected(request('sort') === 'oldest')>Oldest first</option>
                <option value="name" @selected(request('sort') === 'name')>Stall name A–Z</option>
            </select>
        </form>
        @if ($vendors->isEmpty())
            <div class="empty">No vendors match this view.</div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th>STALL</th><th>VENDOR</th><th>EMAIL</th><th>REGISTERED</th><th>STATUS</th><th>ACTION</th></tr></thead>
                    <tbody>
                    @foreach ($vendors as $v)
                        <tr>
                            <td><a href="{{ route('admin.vendors.show', $v) }}"><b>{{ $v->stall_name }}</b></a></td>
                            <td>{{ $v->name }}</td>
                            <td style="word-break:break-all">{{ $v->email }}</td>
                            <td>{{ $v->created_at->format('M j') }}</td>
                            <td><span class="pill st-{{ $v->status }}">{{ ucfirst($v->status) }}</span></td>
                            <td style="white-space:nowrap">
                                @if ($v->status === 'pending')
                                    <form method="POST" action="{{ route('admin.vendors.approve', $v) }}" style="display:inline">@csrf<button class="btn-pill fill sm" type="submit">Approve</button></form>
                                    <button class="btn-pill sm" data-open="rejectModal" data-action="{{ route('admin.vendors.reject', $v) }}" data-slot-name="{{ $v->stall_name }}">Reject</button>
                                @elseif ($v->status === 'suspended')
                                    <form method="POST" action="{{ route('admin.vendors.reactivate', $v) }}" style="display:inline">@csrf<button class="btn-pill sm" type="submit">Reactivate</button></form>
                                @else
                                    <a class="btn-pill sm" href="{{ route('admin.vendors.show', $v) }}">View</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $vendors->links('pagination.fresh') }}
        @endif
    </div>
@endsection

@section('modals')
    <div class="modal-overlay" id="addVendorModal">
        <div class="modal">
            <button type="button" class="x" data-close aria-label="Close">&times;</button>
            <h3>Add vendor account</h3>
            <p class="sub muted">The account is active right away (no approval needed).</p>
            @include('partials.errors', ['modal' => 'addVendorModal'])
            <form method="POST" action="{{ route('admin.vendors.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="addVendorModal">
                <label>Vendor name</label><input class="input" name="name" value="{{ old('_modal') === 'addVendorModal' ? old('name') : '' }}" required>
                <label>Stall name</label><input class="input" name="stall_name" value="{{ old('_modal') === 'addVendorModal' ? old('stall_name') : '' }}" required>
                <label>Email</label><input class="input" type="email" name="email" value="{{ old('_modal') === 'addVendorModal' ? old('email') : '' }}" required>
                <label>Contact number <span class="muted small">(optional)</span></label><input class="input" name="contact_number" value="{{ old('_modal') === 'addVendorModal' ? old('contact_number') : '' }}">
                <label>Password <span class="muted small">(leave empty to make a temporary one)</span></label><input class="input" type="text" name="password" minlength="8" autocomplete="off">
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Create account</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="rejectModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-x-lg"></i></div>
            <h3>Reject <span data-slot="name">this stall</span>?</h3>
            <p>The vendor will see the reason when they try to log in.</p>
            @include('partials.errors', ['modal' => 'rejectModal'])
            <form method="POST" data-dyn action="#">
                @csrf
                <input type="hidden" name="_modal" value="rejectModal">
                <label style="text-align:left">Reason for rejection</label>
                <input class="input" name="reason" maxlength="150" required placeholder="e.g. Could not verify the stall">
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Reject</button>
                </div>
            </form>
        </div>
    </div>
@endsection
