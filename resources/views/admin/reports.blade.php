@extends('layouts.app')
@section('title', 'System Reports')
@section('content')
    <div class="card">
        <div class="page-head">
            <div style="flex:1;min-width:240px"><h1>System Reports</h1><p class="muted">Combined data from all stalls.</p></div>
            <form method="GET" action="{{ route('admin.reports') }}" class="filter-row">
                <select class="input" name="period" onchange="this.form.submit()" title="Period">
                    @foreach ($periods as $k => $label)<option value="{{ $k }}" @selected($key === (string) $k)>{{ $label }}</option>@endforeach
                </select>
                <select class="input" name="unit" onchange="this.form.submit()" title="Unit of measure">
                    @foreach ($unitOptions as $k => $label)<option value="{{ $k }}" @selected($unit === $k)>{{ $label }}</option>@endforeach
                </select>
            </form>
        </div>
        <p class="muted small range-note">Showing <b>{{ $rangeText }}</b>. Waste figures are in {{ \App\Support\Units::many($unit) }}.@if ($unitOptions->count() > 1) Different units cannot be added together, so choose one unit at a time.@endif</p>
        <div class="rep-stats">
            <div class="stat s-white"><span>Total vendors</span><b>{{ $totalVendors }}</b></div>
            <div class="stat s-green"><span>Active this week</span><b>{{ $activeWeek }}</b></div>
            <div class="stat s-blue"><span>Batches recorded</span><b>{{ $batches }}</b></div>
            <div class="stat s-red"><span>Waste rate ({{ \App\Support\Units::many($unit) }})</span><b>{{ $rate }}%</b></div>
        </div>
        <div class="rep-grid">
            <div class="panel">
                <h4>New vendors per month</h4>
                <div class="bars">
                    @foreach ($months as $i => $m)
                        @php $h = $m['count'] > 0 ? max(6, round($m['count'] / $maxMonth * 100)) : 4; @endphp
                        <div class="bar-col"><span class="muted small">{{ $m['count'] }}</span><div class="bar b{{ $i % 4 }}" style="height:{{ $h }}%"></div><span>{{ $m['label'] }}</span></div>
                    @endforeach
                </div>
            </div>
            <div class="panel">
                <h4>Most wasted fruits (all stalls, in {{ \App\Support\Units::many($unit) }})</h4>
                @if ($byFruit->isEmpty())
                    <p class="muted small">No waste recorded in this period.</p>
                @else
                    <div class="fruit-grid">@foreach ($byFruit as $i => $f)<div class="fg{{ $i }}"><b>{{ fmt_qty($f->qty, $unit) }}</b>{{ $f->name }}</div>@endforeach</div>
                @endif
            </div>
        </div>
        <p class="muted small mt">Only combined totals are shown. Individual vendor records stay private.</p>
    </div>
@endsection
