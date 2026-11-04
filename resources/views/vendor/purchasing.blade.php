@extends('layouts.app')
@section('title', 'Purchasing Support')
@section('content')
    <div class="card">
        <div class="page-head">
            <div><h1>Purchasing Support</h1><p class="muted">Suggestions for your next delivery, based on your past sales and waste.</p></div>
            <form method="GET" action="{{ route('vendor.purchasing') }}">
                <select class="input" name="period" onchange="this.form.submit()" style="min-width:150px">
                    @foreach ($periods as $k => $label)<option value="{{ $k }}" @selected($period === (string) $k)>{{ $label }}</option>@endforeach
                </select>
            </form>
        </div>

        <div class="mini">
            <div class="stat s-red plain"><div class="top" style="justify-content:center">Buy less</div><div class="num">{{ $summary['less'] }} fruit{{ $summary['less'] === 1 ? '' : 's' }}</div></div>
            <div class="stat s-gold plain"><div class="top" style="justify-content:center">Keep the same</div><div class="num">{{ $summary['same'] }} fruit{{ $summary['same'] === 1 ? '' : 's' }}</div></div>
            <div class="stat s-green plain"><div class="top" style="justify-content:center">Buy more</div><div class="num">{{ $summary['more'] }} fruit{{ $summary['more'] === 1 ? '' : 's' }}</div></div>
        </div>

        @if (count($rows) === 0)
            <div class="empty">There are no deliveries in this period yet. Once you record batches, sales and waste, FreshCycle will suggest how much to buy next time.</div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th class="left">FRUIT</th><th>BOUGHT</th><th>SOLD</th><th>WASTED</th><th>WASTE %</th><th>SUGGESTED ORDER (per delivery)</th><th>ADVICE</th></tr></thead>
                    <tbody>
                    @foreach ($rows as $r)
                        <tr>
                            <td class="left">{{ $r['fruit'] }}</td>
                            <td>{{ fmt_qty($r['bought'], $r['unit']) }}</td>
                            <td>{{ fmt_qty($r['sold'], $r['unit']) }}</td>
                            <td>{{ fmt_qty($r['wasted'], $r['unit']) }}</td>
                            <td>{{ round($r['rate']) }}%</td>
                            <td><b>{{ fmt_qty($r['suggest'], $r['unit']) }}</b></td>
                            <td><span class="pill {{ $r['advice'] === 'Buy less' ? 'risk-high' : ($r['advice'] === 'Buy more' ? 'risk-low' : 'risk-medium') }}">{{ $r['advice'] }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($tip)
                <div class="strip" style="background:var(--trow);border-color:transparent;font-size:14.9px">
                    <b>{{ $tip['fruit'] }}:</b> about {{ round($tip['rate'] / 10) }} out of every 10 were wasted. Try ordering {{ fmt_qty($tip['suggest'], $tip['unit']) }} per delivery instead of about {{ fmt_qty(round($tip['avg']), $tip['unit']) }}.
                </div>
            @endif
        @endif
        <p class="muted small mt">Suggestions are a guide based on your own sales and waste records. Fruits with 25% or more waste are marked "Buy less"; fruits that sold out with very little waste are marked "Buy more".</p>
    </div>
@endsection
