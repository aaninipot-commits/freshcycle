@extends('layouts.app')
@section('title', 'Fruit Inventory')
@section('content')
    <div class="tabs">
        <a class="tab active" href="{{ route('vendor.inventory') }}">Fruit Inventory</a>
        <a class="tab" href="{{ route('vendor.inventory.history') }}">Movement History</a>
    </div>
    <div class="card">
        <div class="page-head">
            <div><h1>Fruit Inventory</h1><p class="muted">All fruit batches. Click a batch to see its details, update its condition, edit or delete it.</p></div>
            <button class="btn btn-orange" data-open="addBatchModal"><i class="bi bi-plus-lg"></i> Add Fruit Batch</button>
        </div>

        <form class="filters" method="GET" action="{{ route('vendor.inventory') }}">
            <input class="input grow" type="search" name="q" value="{{ request('q') }}" placeholder="Search fruit or batch">
            <select class="input" name="type" onchange="this.form.submit()">
                <option value="">All types</option>
                @foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->name }}</option>@endforeach
            </select>
            <select class="input" name="condition" onchange="this.form.submit()">
                <option value="">All conditions</option>
                @foreach (\App\Models\Batch::CONDITIONS as $c)<option @selected(request('condition') === $c)>{{ $c }}</option>@endforeach
            </select>
            <select class="input" name="show" onchange="this.form.submit()">
                <option value="in" @selected($show === 'in')>In stock</option>
                <option value="out" @selected($show === 'out')>Sold out</option>
                <option value="all" @selected($show === 'all')>All batches</option>
            </select>
        </form>

        @if ($batches->isEmpty())
            <div class="empty">
                @if (request()->hasAny(['q', 'type', 'condition']) || $show !== 'in') No batches match your search. @else You have no fruit in stock yet. Use <b>Add Fruit Batch</b> when a new delivery arrives. @endif
            </div>
        @else
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th>FRUIT</th><th>BATCH</th><th>QTY</th><th>RECEIVED</th><th>CONDITION</th><th>DAYS LEFT</th></tr></thead>
                    <tbody>
                    @foreach ($batches as $b)
                        <tr class="clickable js-batch-row" data-url="{{ route('vendor.inventory.show', $b) }}" title="Click for batch details">
                            <td>{{ $b->fruitType->name }}</td>
                            <td>Batch {{ $b->label() }}</td>
                            <td>{{ fmt_qty($b->quantity_remaining, $b->unit) }}</td>
                            <td>{{ $b->date_received->format('M j') }}</td>
                            @if ($b->quantity_remaining <= 0)
                                <td><span class="pill sold-out">Sold out</span></td>
                                <td>—</td>
                            @else
                                <td><span class="pill {{ $b->conditionClass() }}">{{ $b->condition }}</span></td>
                                <td>{{ fmt_days($b->daysLeft()) }}</td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $batches->links('pagination.fresh') }}
        @endif
    </div>
@endsection

@section('modals')
    <div class="modal-overlay" id="addBatchModal">
        <div class="modal">
            <h3>Add fruit batch</h3>
            <p class="sub muted">New delivery received at the stall.</p>
            @include('partials.errors', ['modal' => 'addBatchModal'])
            <form method="POST" action="{{ route('vendor.inventory.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="addBatchModal">
                <label for="batchFruit">Fruit type</label>
                <select class="input" id="batchFruit" name="fruit_type_id" data-url="{{ route('vendor.fruit-types.index') }}" required>
                    @foreach ($types as $t)<option value="{{ $t->id }}" data-shelf="{{ $t->default_shelf_life_days }}" data-unit="{{ $t->default_unit }}" @selected(old('fruit_type_id') == $t->id)>{{ $t->name }}</option>@endforeach
                    <option value="__new__">+ Add new fruit type</option>
                </select>
                <div class="row2">
                    <div><label for="qty">Quantity</label><input class="input" id="qty" type="number" name="quantity_received" step="{{ \App\Support\Units::step(old('unit', $types->first()?->default_unit ?? 'kg')) }}" min="{{ \App\Support\Units::min(old('unit', $types->first()?->default_unit ?? 'kg')) }}" value="{{ old('quantity_received') }}" placeholder="e.g. 20" required></div>
                    <div><label for="batchUnit">Unit of measure</label>
                        <select class="input" id="batchUnit" name="unit">
                            @foreach (\App\Support\Units::LIST as $k => $un)<option value="{{ $k }}" data-step="{{ $un['step'] }}" @selected(old('unit', $types->first()?->default_unit ?? 'kg') === $k)>{{ $un['label'] }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="row2">
                    <div><label for="recv">Date received</label><input class="input" id="recv" type="date" name="date_received" value="{{ old('date_received', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                    <div><label for="batchShelf">Shelf life (days)</label><input class="input" id="batchShelf" type="number" name="shelf_life_days" min="1" max="365" value="{{ old('shelf_life_days', $types->first()?->default_shelf_life_days) }}" placeholder="e.g. 5" required></div>
                </div>
                <label for="cond">Initial condition</label>
                <select class="input" id="cond" name="condition">
                    @foreach (\App\Models\Batch::CONDITIONS as $c)@continue($c === 'Spoiled')<option @selected(old('condition', 'Fresh') === $c)>{{ $c }}</option>@endforeach
                </select>
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Add fruit batch</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="newFruitModal">
        <div class="modal">
            <button type="button" class="x" data-back="addBatchModal" aria-label="Close">&times;</button>
            <h3>New fruit type</h3>
            <p class="sub muted">Set defaults once — reused for every future batch.</p>
            <div class="alert-error" id="newFruitError" style="display:none"></div>
            <form id="newFruitForm" method="POST" action="{{ route('vendor.fruit-types.store') }}">
                @csrf
                <label for="nfName">Fruit name</label>
                <input class="input" id="nfName" name="name" placeholder="e.g. Watermelon" required>
                <label for="nfShelf">Default shelf life (days)</label>
                <input class="input" id="nfShelf" type="number" name="default_shelf_life_days" min="1" max="365" placeholder="e.g. 7" required>
                <label for="nfUnit">Default unit of measure</label>
                <select class="input" id="nfUnit" name="default_unit">
                    @foreach (\App\Support\Units::LIST as $k => $un)<option value="{{ $k }}">{{ $un['label'] }}</option>@endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:18px">Save fruit type</button>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="batchModal">
        <div class="modal wide">
            <button type="button" class="x" data-close aria-label="Close">&times;</button>
            <div id="batchDetailBody"></div>
        </div>
    </div>

    <div class="modal-overlay" id="editBatchModal">
        <div class="modal">
            <button type="button" class="x" data-close aria-label="Close">&times;</button>
            <h3>Edit batch</h3>
            <p class="sub muted" data-slot="title"></p>
            @include('partials.errors', ['modal' => 'editBatchModal'])
            <form method="POST" data-dyn action="{{ old('batch_ref') ? route('vendor.inventory.update', old('batch_ref')) : '#' }}">
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="editBatchModal">
                <input type="hidden" name="batch_ref" value="{{ old('batch_ref') }}">
                <div class="row2">
                    <div><label>Quantity received (<span data-slot="unit">kg</span>)</label><input class="input" type="number" name="quantity_received" step="any" min="0.01" value="{{ old('quantity_received') }}" required></div>
                    <div><label>Date received</label><input class="input" type="date" name="date_received" max="{{ now()->toDateString() }}" value="{{ old('date_received') }}" required></div>
                </div>
                <label>Estimated shelf life (days)</label>
                <input class="input" type="number" name="shelf_life_days" min="1" max="365" value="{{ old('shelf_life_days') }}" required>
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="deleteBatchModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-trash3-fill"></i></div>
            <h3>Delete this batch?</h3>
            <p><b data-slot="title"></b> will be removed together with its sales and waste records. This cannot be undone.</p>
            <form method="POST" data-dyn action="#">
                @csrf @method('DELETE')
                <div class="actions">
                    <button type="button" class="btn btn-outline" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Delete batch</button>
                </div>
            </form>
        </div>
    </div>
@endsection
