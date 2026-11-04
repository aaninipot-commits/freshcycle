<h3>{{ $batch->fruitType->name }} — Batch {{ $batch->label() }}</h3>
<p class="sub muted">Batch details and condition</p>
<div class="kv" style="grid-template-columns:150px 1fr;gap:6px 12px;font-size:14px;margin:10px 0">
    <span class="muted">Received</span><span>{{ $batch->date_received->format('M j, Y') }}</span>
    <span class="muted">Quantity</span><span>{{ fmt_qty($batch->quantity_remaining, $batch->unit) }} left of {{ fmt_qty($batch->quantity_received, $batch->unit) }}</span>
    <span class="muted">Shelf life</span><span>{{ $batch->shelf_life_days }} days</span>
    <span class="muted">Expected spoilage</span><span>{{ $batch->expected_spoilage_date->format('M j, Y') }} ({{ fmt_days($batch->daysLeft()) }})</span>
    <span class="muted">Batch age</span><span>{{ $batch->batchAge() }} day{{ $batch->batchAge() === 1 ? '' : 's' }}</span>
</div>
<form method="POST" action="{{ route('vendor.inventory.condition', $batch) }}">
    @csrf
    <label>Update condition</label>
    <select class="input" name="condition">
        @foreach (\App\Models\Batch::CONDITIONS as $c)<option @selected($batch->condition === $c)>{{ $c }}</option>@endforeach
    </select>
    <label>Note <span class="muted small">(optional)</span></label>
    <input class="input" name="note" maxlength="120" placeholder="e.g. Bruised after delivery">
    <div class="actions">
        <button type="button" class="btn btn-outline" data-close>Close</button>
        <button type="submit" class="btn btn-primary">Save condition</button>
    </div>
</form>
<div style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap">
    <button type="button" class="btn-pill" data-open="editBatchModal" data-action="{{ route('vendor.inventory.update', $batch) }}" data-input-batch_ref="{{ $batch->id }}" data-input-quantity_received="{{ $batch->quantity_received }}" data-input-date_received="{{ $batch->date_received->toDateString() }}" data-input-shelf_life_days="{{ $batch->shelf_life_days }}" data-slot-unit="{{ \App\Support\Units::many($batch->unit) }}" data-slot-title="{{ $batch->fruitType->name }} — Batch {{ $batch->label() }}"><i class="bi bi-pencil"></i> Edit details</button>
    <button type="button" class="btn-pill" style="border-color:#c62828;color:#c62828" data-open="deleteBatchModal" data-action="{{ route('vendor.inventory.destroy', $batch) }}" data-slot-title="{{ $batch->fruitType->name }} — Batch {{ $batch->label() }}"><i class="bi bi-trash3"></i> Delete batch</button>
</div>
<h4 style="margin:18px 0 6px;font-size:14.9px">Condition history</h4>
@foreach ($batch->conditionLogs->reverse() as $log)
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:6px 0;border-top:1px solid #eee;font-size:14px">
        <span>{{ $log->created_at->format('M j') }}</span>
        <span class="muted small" style="flex:1;text-align:center">{{ $log->note }}</span>
        <span class="pill {{ \App\Models\Batch::conditionClassFor($log->condition) }}">{{ $log->condition }}</span>
    </div>
@endforeach
