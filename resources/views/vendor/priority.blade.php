@extends('layouts.app')
@section('title', 'Priority Sales')
@section('content')
    <div class="card">
        <div class="page-head"><div><h1>Priority to sell</h1><p class="muted">Ranked by shelf life, condition, batch age and movement. Click a batch to record a sale.</p></div></div>
        @forelse ($list as $i => $b)
            @php
                [$label, $dot] = in_array($b->risk, ['Critical', 'High']) ? ['HIGH RISK', 'dot-red'] : ($b->risk === 'Moderate' ? ['MEDIUM RISK', 'dot-orange'] : ['MONITOR', 'dot-yellow']);
                $d = $b->daysLeft();
                $parts = [$b->condition, $d <= 0 ? 'Due today' : fmt_days($d).' left', 'Batch age '.$b->batchAge().' days'];
                if ($b->slow) { $parts[] = 'Slow movement'; }
            @endphp
            <a class="rank-row" href="{{ route('vendor.sales', ['batch' => $b->id]) }}" title="Record a sale for this batch">
                <span class="no">{{ $i + 1 }}</span>
                <span class="info"><span class="nm">{{ $b->fruitType->name }} - Batch {{ $b->label() }}</span><br><span class="sm">{{ implode(' · ', $parts) }} · {{ fmt_qty($b->quantity_remaining, $b->unit) }}</span></span>
                <span class="rank-risk"><span class="dot {{ $dot }}"></span>{{ $label }}</span>
            </a>
        @empty
            <div class="empty">No fruit in stock to rank yet. Add a batch in Fruit Inventory.</div>
        @endforelse
    </div>
@endsection
