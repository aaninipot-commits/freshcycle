@extends('layouts.app')
@section('title', 'Activity Logs')
@section('content')
    <div class="card">
        <div class="page-head"><div><h1>Activity Logs</h1><p class="muted">Record of important actions in the system.</p></div></div>
        <form class="filters" method="GET" action="{{ route('admin.logs') }}">
            <input class="input grow" type="search" name="q" value="{{ request('q') }}" placeholder="Search user or action">
            <select class="input" name="role" onchange="this.form.submit()">
                <option value="">All roles</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                <option value="vendor" @selected(request('role') === 'vendor')>Vendor</option>
            </select>
            <select class="input" name="range" onchange="this.form.submit()">
                @foreach ($ranges as $k => $label)<option value="{{ $k }}" @selected($range === (string) $k)>{{ $label }}</option>@endforeach
            </select>
        </form>
        @if ($logs->isEmpty())
            <div class="empty">No activity found for this filter.</div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th>DATE &amp; TIME</th><th>USER</th><th>ROLE</th><th>ACTION</th></tr></thead>
                    <tbody>
                    @foreach ($logs as $l)
                        <tr>
                            <td>{{ $l->created_at->format('M j · g:i A') }}</td>
                            <td>{{ $l->user_name }}</td>
                            <td><span class="pill role-{{ $l->role }}">{{ ucfirst($l->role) }}</span></td>
                            <td>{{ $l->action }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $logs->links('pagination.fresh') }}
        @endif
    </div>
@endsection
