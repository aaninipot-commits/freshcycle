@extends('layouts.app')
@section('title', 'Movement History')
@section('content')
    <div class="tabs">
        <a class="tab" href="{{ route('vendor.inventory') }}">Fruit Inventory</a>
        <a class="tab active" href="{{ route('vendor.inventory.history') }}">Movement History</a>
    </div>
    <div class="card">
        <div class="page-head"><div><h1>Movement History</h1><p class="muted">Every delivery, sale and waste record, newest first.</p></div></div>
        <form class="filters" method="GET" action="{{ route('vendor.inventory.history') }}">
            <input class="input grow" type="search" name="q" value="{{ request('q') }}" placeholder="Search fruit">
            <select class="input" name="type" onchange="this.form.submit()">
                <option value="">All movements</option>
                <option value="received" @selected($type === 'received')>Received</option>
                <option value="sold" @selected($type === 'sold')>Sold</option>
                <option value="wasted" @selected($type === 'wasted')>Wasted</option>
            </select>
        </form>
        @if ($items->isEmpty())
            <div class="empty">No movements found yet. Add a batch, then record sales or waste to build your history.</div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th>DATE &amp; TIME</th><th>FRUIT</th><th>BATCH</th><th>MOVEMENT</th><th>QTY</th><th>BALANCE</th></tr></thead>
                    <tbody>
                    @foreach ($items as $r)
                        <tr>
                            <td>{{ $r['at']->format($r['has_time'] ? 'M j, Y · g:i A' : 'M j, Y') }}</td>
                            <td>{{ $r['fruit'] }}</td>
                            <td>Batch {{ $r['batch'] }}</td>
                            <td><span class="pill t-{{ strtolower($r['type']) }}">{{ $r['type'] }}</span></td>
                            <td><b>{{ $r['type'] === 'Received' ? '+' : '−' }}{{ fmt_qty($r['qty'], $r['unit']) }}</b></td>
                            <td>{{ fmt_qty($r['balance'], $r['unit']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $items->links('pagination.fresh') }}
        @endif
    </div>
@endsection
