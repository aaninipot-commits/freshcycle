@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="page-head">
        <div class="title-icon"><span class="ico">🍊</span><div><h1>Dashboard</h1><p class="muted">Monitor your fruit inventory and spoilage risk.</p></div></div>
    </div>

    <div class="stats">
        <a class="stat s-orange" href="{{ route('vendor.inventory') }}"><div class="top"><i class="bi bi-box-seam-fill"></i> Total Inventory</div><div class="num">{{ $inventoryCount }} <i class="bi bi-arrow-right"></i></div><div class="cap">{{ $inventoryCount === 1 ? 'batch' : 'batches' }} in stock</div><div class="cap" style="opacity:.75">{{ $inventoryTotals }}</div></a>
        <a class="stat s-gold" href="{{ route('vendor.alerts') }}"><div class="top"><i class="bi bi-exclamation-triangle-fill"></i> At Risk</div><div class="num">{{ $atRisk }} <i class="bi bi-arrow-right"></i></div><div class="cap">batches need attention</div></a>
        <a class="stat s-coral" href="{{ route('vendor.priority') }}"><div class="top"><i class="bi bi-cart-fill"></i> Priority to Sell</div><div class="num">{{ $toSell }} <i class="bi bi-arrow-right"></i></div><div class="cap">batches to sell first</div></a>
        <a class="stat s-red" href="{{ route('vendor.waste') }}"><div class="top"><i class="bi bi-trash3-fill"></i> Waste Today</div><div class="num">{{ $wasteCount }} <i class="bi bi-arrow-right"></i></div><div class="cap">{{ $wasteCount === 1 ? 'waste record' : 'waste records' }} today</div><div class="cap" style="opacity:.75">{{ $wasteTotals }}</div></a>
    </div>

    <div class="card">
        <div class="page-head" style="margin-bottom:10px">
            <div class="title-icon"><span class="ico" style="font-size:21.4px">🍊</span><div><h2 class="sec" style="margin:0">Priority Fruits</h2><p class="muted small">Fruits that need your attention based on shelf life, condition and risk.</p></div></div>
            <a class="btn-pill" href="{{ route('vendor.priority') }}">View All <i class="bi bi-arrow-right"></i></a>
        </div>
        @if ($top->isEmpty())
            <div class="empty">No fruit in stock yet. <a href="{{ route('vendor.inventory') }}" style="color:#E8620A">Add your first batch</a> to start tracking spoilage risk.</div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th class="left">FRUIT</th><th>CONDITION</th><th>DAYS LEFT</th><th>RISK</th><th>ACTION</th></tr></thead>
                    <tbody>
                    @foreach ($top as $b)
                        @php $high = in_array($b->risk, ['Critical', 'High']); $rk = $high ? ['High', 'risk-high'] : ($b->risk === 'Moderate' ? ['Medium', 'risk-medium'] : ['Low', 'risk-low']); @endphp
                        <tr>
                            <td class="left fruit-cell">{{ $b->fruitType->name }}<small class="muted">Batch {{ $b->label() }} · {{ fmt_qty($b->quantity_remaining, $b->unit) }}</small></td>
                            <td><span class="pill {{ $b->conditionClass() }}">{{ $b->condition }}</span></td>
                            <td>{{ fmt_days($b->daysLeft()) }}</td>
                            <td><span class="pill {{ $rk[1] }}">{{ $rk[0] }}</span></td>
                            <td>
                                @if ($high)
                                    <a class="btn-pill fill sm" href="{{ route('vendor.sales', ['batch' => $b->id]) }}">Sell First</a>
                                @else
                                    <a class="btn-pill sm" href="{{ route('vendor.inventory', ['q' => $b->fruitType->name]) }}">Monitor</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="page-head" style="margin-bottom:6px">
            <div><h2 class="sec" style="margin:0">Recent Activity</h2><p class="muted small">Your latest deliveries, sales and waste.</p></div>
            <a class="btn-pill" href="{{ route('vendor.inventory.history') }}">View History <i class="bi bi-arrow-right"></i></a>
        </div>
        @forelse ($recent as $r)
            @php $icon = ['Received' => 'bi-box-arrow-in-down', 'Sold' => 'bi-cart-check', 'Wasted' => 'bi-trash3'][$r['type']]; @endphp
            <div class="act">
                <span class="ai ai-{{ strtolower($r['type']) }}"><i class="bi {{ $icon }}"></i></span>
                <span style="flex:1">{{ $r['type'] }} <b>{{ fmt_qty($r['qty'], $r['unit']) }}</b> of {{ $r['fruit'] }} <span class="muted">(Batch {{ $r['batch'] }})</span></span>
                <span class="muted small">{{ $r['at']->format($r['has_time'] ? 'M j · g:i A' : 'M j') }}</span>
            </div>
        @empty
            <div class="empty">Nothing has happened yet. Add your first batch in Fruit Inventory.</div>
        @endforelse
    </div>
@endsection
