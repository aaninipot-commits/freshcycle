@extends('layouts.app')
@section('title', 'Waste Records')
@section('open_modal', $selected ? 'wasteModal' : '')
@section('content')
    <div class="card">
        <div class="page-head">
            <div><h1>Waste Records</h1><p class="muted">Log fruits that could not be sold.</p></div>
            <button class="btn btn-orange" data-open="wasteModal"><i class="bi bi-plus-lg"></i> Log Waste</button>
        </div>
        @if ($records->isEmpty())
            <div class="empty">No waste recorded yet. That is good news. Use <b>Log Waste</b> when fruit has to be thrown away.</div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th>FRUIT</th><th>BATCH</th><th>QTY WASTED</th><th>DATE</th><th>REASON</th><th>ACTION</th></tr></thead>
                    <tbody>
                    @foreach ($records as $r)
                        <tr>
                            <td>{{ $r->batch->fruitType->name }}</td>
                            <td>Batch {{ $r->batch->label() }}</td>
                            <td>{{ fmt_qty($r->quantity_kg, $r->batch->unit) }}</td>
                            <td>{{ $r->wasted_at->format('M j') }}</td>
                            <td>{{ $r->reason }}</td>
                            <td><button class="btn-pill sm" data-open="undoModal" data-action="{{ route('vendor.waste.destroy', $r) }}" data-slot-what="{{ fmt_qty($r->quantity_kg, $r->batch->unit) }} of {{ $r->batch->fruitType->name }}">Undo</button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $records->links('pagination.fresh') }}
        @endif
        <div class="strip">
            Most wasted this month
            <div class="items">
                @forelse ($top as $t)<span>{{ $t->name }} · {{ fmt_qty($t->qty, $t->unit) }}</span>@empty<span class="muted">Nothing wasted this month</span>@endforelse
            </div>
        </div>
    </div>
@endsection

@section('modals')
    <div class="modal-overlay" id="undoModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-arrow-counterclockwise"></i></div>
            <h3>Undo this waste record?</h3>
            <p><b data-slot="what"></b> will be added back to the batch and the record will be removed from your history.</p>
            <form method="POST" data-dyn action="#">
                @csrf @method('DELETE')
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Undo waste</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="wasteModal">
        <div class="modal">
            <h3>Log waste</h3>
            <p class="sub muted">Record fruit that could not be sold.</p>
            @include('partials.errors', ['modal' => 'wasteModal'])
            @if ($stock->isEmpty())
                <div class="empty">You have no fruit in stock to record as waste.</div>
                <div class="actions"><button type="button" class="btn btn-outline" data-close>Close</button></div>
            @else
                <form method="POST" action="{{ route('vendor.waste.store') }}" data-calc>
                    @csrf
                    <input type="hidden" name="_modal" value="wasteModal">
                    <label>Fruit &amp; batch</label>
                    <select class="input js-batch" name="batch_id" required>
                        @foreach ($stock as $b)
                            <option value="{{ $b->id }}" data-remaining="{{ $b->quantity_remaining }}" data-us="{{ \App\Support\Units::one($b->unit) }}" data-up="{{ \App\Support\Units::many($b->unit) }}" data-step="{{ \App\Support\Units::step($b->unit) }}" @selected((int) old('batch_id', $selected) === $b->id)>{{ $b->fruitType->name }} - Batch {{ $b->label() }} ({{ fmt_qty($b->quantity_remaining, $b->unit) }} left)</option>
                        @endforeach
                    </select>
                    <div class="row2">
                        <div><label>Quantity wasted (<span class="js-unit">kg</span>)</label><input class="input js-qty" type="number" name="quantity_kg" step="0.01" min="0.01" value="{{ old('quantity_kg') }}" placeholder="e.g. 6" required></div>
                        <div><label>Remaining</label><input class="input js-rem" type="text" readonly></div>
                    </div>
                    <label>Reason</label>
                    <select class="input" name="reason">
                        @foreach (\App\Models\WasteRecord::REASONS as $r)<option @selected(old('reason') === $r)>{{ $r }}</option>@endforeach
                    </select>
                    <div class="actions">
                        <button type="button" class="btn btn-outline" data-close>Cancel</button>
                        <button type="submit" class="btn btn-primary">Log waste</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
