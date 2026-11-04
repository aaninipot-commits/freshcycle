@extends('layouts.app')
@section('title', 'Reports & Analytics')
@section('content')
    <div class="card">
        <div class="page-head">
            <div style="flex:1;min-width:240px"><h1>Reports &amp; Analytics</h1><p class="muted">Sales and waste trends for your stall.</p></div>
            <form method="GET" action="{{ route('vendor.reports') }}" class="filter-row">
                <select class="input" name="period" onchange="this.form.submit()" title="Period">
                    @foreach ($periods as $k => $label)<option value="{{ $k }}" @selected($key === (string) $k)>{{ $label }}</option>@endforeach
                </select>
                <select class="input" name="unit" onchange="this.form.submit()" title="Unit of measure">
                    @foreach ($unitOptions as $k => $label)<option value="{{ $k }}" @selected($unit === $k)>{{ $label }}</option>@endforeach
                </select>
            </form>
        </div>
        <p class="muted small range-note">Showing <b>{{ $rangeText }}</b> · in {{ \App\Support\Units::many($unit) }}.@if ($unitOptions->count() > 1) Different units cannot be added together, so choose one unit at a time.@endif</p>
        <div class="rep-stats">
            <div class="stat s-blue"><span>Received</span><b>{{ fmt_qty($received, $unit) }}</b></div>
            <div class="stat s-green"><span>Sold</span><b>{{ fmt_qty($sold, $unit) }}</b></div>
            <div class="stat s-gray"><span>Wasted</span><b>{{ fmt_qty($wasted, $unit) }}</b></div>
            <div class="stat s-red"><span>Waste rate</span><b>{{ $rate }}%</b></div>
        </div>
        <div class="rep-grid">
            <div class="panel">
                <h4>{{ ['today' => 'Waste today by time of day', 'year' => 'Monthly waste trend'][$key] ?? 'Weekly waste trend' }} ({{ \App\Support\Units::many($unit) }})</h4>
                <div class="bars">
                    @foreach ($trend as $i => $t)
                        @php $h = $t['qty'] > 0 ? max(6, round($t['qty'] / $maxTrend * 100)) : 4; @endphp
                        <div class="bar-col">
                            <span class="muted small">{{ fmt_kg($t['qty']) }}</span>
                            <div class="bar {{ $t['qty'] > 0 && $t['qty'] == $maxTrend ? 'max' : 'b'.($i % 4) }}" style="height:{{ $h }}%"></div>
                            <span>{{ $t['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="panel">
                <h4>Waste by fruit type</h4>
                @if ($byFruit->isEmpty())
                    <p class="muted small">No waste recorded in this period.</p>
                @else
                    <div class="fruit-grid">
                        @foreach ($byFruit as $i => $f)
                            <div class="fg{{ $i }}"><b>{{ fmt_kg($f->qty) }}</b>{{ $f->name }}</div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
