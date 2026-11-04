@extends('layouts.app')
@section('title', 'Fruit Catalog')
@section('content')
    <div class="card">
        <div class="page-head">
            <div><h1>Fruit Catalog</h1><p class="muted">Fruit types vendors can pick when adding a batch, with their default shelf life and unit of measure.</p></div>
            <button class="btn btn-orange" data-open="addFruitModal"><i class="bi bi-plus-lg"></i> Add Fruit Type</button>
        </div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead><tr><th>FRUIT</th><th>DEFAULT SHELF LIFE</th><th>DEFAULT UNIT</th><th>USED BY</th><th>ACTION</th></tr></thead>
                <tbody>
                @foreach ($types as $t)
                    @php $n = (int) ($usedBy[$t->id] ?? 0); @endphp
                    <tr>
                        <td class="fruit-cell">{{ $t->name }}@if ($t->user_id)<small class="muted">added by a vendor</small>@endif</td>
                        <td>{{ $t->default_shelf_life_days }} {{ $t->default_shelf_life_days === 1 ? 'day' : 'days' }}</td>
                        <td>{{ \App\Support\Units::label($t->default_unit) }}</td>
                        <td>{{ $n }} {{ $n === 1 ? 'vendor' : 'vendors' }}</td>
                        <td style="white-space:nowrap">
                            <button class="btn-edit" data-open="editFruitModal" data-action="{{ route('admin.catalog.update', $t) }}" data-input-name="{{ $t->name }}" data-input-default_shelf_life_days="{{ $t->default_shelf_life_days }}" data-input-default_unit="{{ $t->default_unit }}"><i class="bi bi-pencil-fill"></i> Edit</button>
                            <button class="btn-del" data-open="deleteFruitModal" data-action="{{ route('admin.catalog.destroy', $t) }}" data-slot-name="{{ $t->name }}"><i class="bi bi-trash3-fill"></i> Delete</button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('modals')
    <div class="modal-overlay" id="addFruitModal">
        <div class="modal">
            <button type="button" class="x" data-close aria-label="Close">&times;</button>
            <h3>New fruit type</h3>
            <p class="sub muted">Set the defaults once. Vendors can still change them per batch.</p>
            @include('partials.errors', ['modal' => 'addFruitModal'])
            <form method="POST" action="{{ route('admin.catalog.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="addFruitModal">
                <label>Fruit name</label><input class="input" name="name" value="{{ old('_modal') === 'addFruitModal' ? old('name') : '' }}" placeholder="e.g. Watermelon" required>
                <label>Default shelf life (days)</label><input class="input" type="number" name="default_shelf_life_days" min="1" max="365" value="{{ old('_modal') === 'addFruitModal' ? old('default_shelf_life_days') : '' }}" placeholder="e.g. 7" required>
                <label>Default unit of measure</label>
                <select class="input" name="default_unit">@foreach (\App\Support\Units::LIST as $k => $un)<option value="{{ $k }}" @selected(old('_modal') === 'addFruitModal' && old('default_unit') === $k)>{{ $un['label'] }}</option>@endforeach</select>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:18px">Save fruit type</button>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="editFruitModal">
        <div class="modal">
            <button type="button" class="x" data-close aria-label="Close">&times;</button>
            <h3>Edit fruit type</h3>
            @include('partials.errors', ['modal' => 'editFruitModal'])
            <form method="POST" action="#" data-dyn>
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="editFruitModal">
                <label>Fruit name</label><input class="input" name="name" required>
                <label>Default shelf life (days)</label><input class="input" type="number" name="default_shelf_life_days" min="1" max="365" required>
                <label>Default unit of measure</label>
                <select class="input" name="default_unit">@foreach (\App\Support\Units::LIST as $k => $un)<option value="{{ $k }}">{{ $un['label'] }}</option>@endforeach</select>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:18px">Save changes</button>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="deleteFruitModal">
        <div class="modal confirm">
            <div class="big-ico"><i class="bi bi-trash3-fill"></i></div>
            <h3>Delete <span data-slot="name">this fruit</span>?</h3>
            <p>Fruits that vendors already use in batches cannot be deleted.</p>
            <form method="POST" action="#" data-dyn>
                @csrf @method('DELETE')
                <div class="actions"><button type="button" class="btn btn-outline" data-close>Cancel</button><button type="submit" class="btn btn-primary">Delete</button></div>
            </form>
        </div>
    </div>
@endsection
