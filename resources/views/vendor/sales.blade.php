@extends('layouts.app')
@section('title', 'Sales')
@section('open_modal', $selected ? 'saleModal' : '')
@section('content')
    <div class="card">
        <div class="page-head">
            <div><h1>Sales</h1><p class="muted">Record fruits sold and track remaining stock.</p></div>
            <button class="btn btn-orange" data-open="saleModal"><i class="bi bi-plus-lg"></i> Record Sale</button>
        </div>
        <div class="mini">
            <div class="box">Sold today<b>{{ $soldToday }}</b></div>
            <div class="box">Transactions today<b>{{ $transactions }}</b></div>
            <div class="box">Best seller today<b>{{ $bestSeller }}</b>@if ($bestCount)<span class="small muted" style="display:block">most sales ({{ $bestCount }})</span>@endif</div>
        </div>
        <h2 class="sec">Sales History</h2>
        @if ($sales->isEmpty())
            <div class="empty">No sales recorded yet. Use <b>Record Sale</b> whenever you sell fruit.</div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th>FRUIT</th><th>BATCH</th><th>QTY SOLD</th><th>REMAINING</th><th>DATE</th><th>TIME</th><th>ACTION</th></tr></thead>
                    <tbody>
                    @foreach ($sales as $s)
                        <tr>
                            <td>{{ $s->batch->fruitType->name }}</td>
                            <td>Batch {{ $s->batch->label() }}</td>
                            <td>{{ fmt_qty($s->quantity_kg, $s->batch->unit) }}</td>
                            <td>{{ fmt_qty($s->remaining_after, $s->batch->unit) }}</td>
                            <td>{{ $s->sold_at->format('M j') }}</td>
                            <td>{{ $s->sold_at->format('g:i A') }}</td>
                            <td><button class="btn-pill sm" data-open="undoModal" data-action="{{ route('vendor.sales.destroy', $s) }}" data-slot-what="{{ fmt_qty($s->quantity_kg, $s->batch->unit) }} of {{ $s->batch->fruitType->name }}">Undo</button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $sales->links('pagination.fresh') }}
        @endif
    </div>
@endsection

@section('modals')
    <div class="modal-overlay" id="undoModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-arrow-counterclockwise"></i></div>
            <h3>Undo this sale?</h3>
            <p><b data-slot="what"></b> will be added back to the batch and the sale will be removed from your history.</p>
            <form method="POST" data-dyn action="#">
                @csrf @method('DELETE')
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Undo sale</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="saleModal">
        <div class="modal">
            <h3>Record a sale</h3>
            <p class="sub muted">Pick the batch sold. Remaining stock updates automatically.</p>
            @include('partials.errors', ['modal' => 'saleModal'])
            @if ($stock->isEmpty())
                <div class="empty">You have no fruit in stock. Add a batch in Fruit Inventory first.</div>
                <div class="actions"><button type="button" class="btn btn-outline" data-close>Close</button></div>
            @else
                <form method="POST" action="{{ route('vendor.sales.store') }}" data-calc>
                    @csrf
                    <input type="hidden" name="_modal" value="saleModal">
                    <label>Fruit &amp; batch</label>
                    <select class="input js-batch" name="batch_id" required>
                        @foreach ($stock as $b)
                            <option value="{{ $b->id }}" data-remaining="{{ $b->quantity_remaining }}" data-us="{{ \App\Support\Units::one($b->unit) }}" data-up="{{ \App\Support\Units::many($b->unit) }}" data-step="{{ \App\Support\Units::step($b->unit) }}" @selected((int) old('batch_id', $selected) === $b->id)>{{ $b->fruitType->name }} - Batch {{ $b->label() }} ({{ fmt_qty($b->quantity_remaining, $b->unit) }} left)</option>
                        @endforeach
                    </select>
                    <div class="row2">
                        <div><label>Quantity sold (<span class="js-unit">kg</span>)</label><input class="input js-qty" type="number" name="quantity_kg" step="0.01" min="0.01" value="{{ old('quantity_kg') }}" placeholder="e.g. 4" required></div>
                        <div><label>Remaining</label><input class="input js-rem" type="text" readonly></div>
                    </div>
                    <label>Date &amp; time</label>
                    <input class="input" type="datetime-local" name="sold_at" value="{{ old('sold_at', now()->format('Y-m-d\TH:i')) }}" required>
                    <div class="actions">
                        <button type="button" class="btn btn-outline" data-close>Cancel</button>
                        <button type="submit" class="btn btn-primary">Save sale</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
