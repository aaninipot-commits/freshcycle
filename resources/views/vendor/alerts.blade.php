@extends('layouts.app')
@section('title', 'Spoilage Alerts')
@section('content')
    <div class="card">
        <div class="page-head"><div><h1>Spoilage Alerts</h1><p class="muted">Fruits grouped by how urgently they need attention.</p></div></div>
        <div class="tier">
            <div class="t-critical">Critical<b>{{ $counts['Critical'] }}</b></div>
            <div class="t-high">High<b>{{ $counts['High'] }}</b></div>
            <div class="t-moderate">Moderate<b>{{ $counts['Moderate'] }}</b></div>
            <div class="t-low">Low<b>{{ $counts['Low'] }}</b></div>
        </div>
        <p style="margin-bottom:10px">Needs action now</p>
        @forelse ($urgent as $b)
            <div class="alert-row">
                <div>
                    <div class="nm">{{ $b->fruitType->name }} - Batch {{ $b->label() }}</div>
                    <div class="sm">{{ \App\Services\SpoilageService::reason($b) }} · {{ fmt_qty($b->quantity_remaining, $b->unit) }}</div>
                </div>
                <a class="btn-sell" href="{{ route('vendor.sales', ['batch' => $b->id]) }}">Sell First</a>
            </div>
        @empty
            <div class="empty">Nothing needs action right now. Your stock looks healthy.</div>
        @endforelse
    </div>
@endsection
