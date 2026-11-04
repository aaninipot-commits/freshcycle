<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\WasteRecord;
use App\Support\Units;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WasteController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $top = WasteRecord::where('waste_records.user_id', $u->id)
            ->whereBetween('wasted_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->join('batches', 'batches.id', '=', 'waste_records.batch_id')
            ->join('fruit_types', 'fruit_types.id', '=', 'batches.fruit_type_id')
            ->groupBy('fruit_types.name', 'batches.unit')
            ->selectRaw('fruit_types.name as name, batches.unit as unit, SUM(waste_records.quantity_kg) as qty')
            ->orderByDesc('qty')->limit(3)->get();

        return view('vendor.waste', [
            'records' => WasteRecord::with('batch.fruitType')->where('user_id', $u->id)->latest('wasted_at')->latest('id')->paginate(15),
            'top' => $top,
            'stock' => Batch::with('fruitType')->where('user_id', $u->id)->where('quantity_remaining', '>', 0)->orderBy('expected_spoilage_date')->get(),
            'selected' => (int) $request->query('batch'),
        ]);
    }

    public function store(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'batch_id' => 'required|integer',
            'quantity_kg' => 'required|numeric|min:0.01|max:99999',   // quantity in the batch's own unit
            'reason' => ['required', Rule::in(WasteRecord::REASONS)],
        ], ['quantity_kg.required' => 'Enter how many were wasted.']);

        DB::transaction(function () use ($u, $data) {
            $b = Batch::where('user_id', $u->id)->lockForUpdate()->find($data['batch_id']);
            if (! $b || $b->quantity_remaining <= 0) {
                throw ValidationException::withMessages(['batch_id' => 'Choose a batch that is still in stock.']);
            }
            $qty = round((float) $data['quantity_kg'], 2);
            if (Units::isWhole($b->unit) && floor($qty) != $qty) {
                throw ValidationException::withMessages(['quantity_kg' => 'Use a whole number of '.Units::many($b->unit).'.']);
            }
            if ($qty > $b->quantity_remaining) {
                throw ValidationException::withMessages(['quantity_kg' => 'Only '.fmt_qty($b->quantity_remaining, $b->unit).' left in this batch.']);
            }
            $b->quantity_remaining = round($b->quantity_remaining - $qty, 2);
            $b->save();
            WasteRecord::create(['user_id' => $u->id, 'batch_id' => $b->id, 'quantity_kg' => $qty, 'remaining_after' => $b->quantity_remaining, 'reason' => $data['reason'], 'wasted_at' => Carbon::now()]);
        });

        return redirect()->route('vendor.waste')->with('success', 'Waste recorded. Remaining stock was updated.');
    }

    /** Undo a waste record: the quantity goes back to the batch. */
    public function destroy(Request $request, WasteRecord $record)
    {
        abort_unless($record->user_id === $request->user()->id, 403);
        $record->load('batch');
        $text = fmt_qty($record->quantity_kg, $record->batch->unit ?? 'kg');

        DB::transaction(function () use ($record) {
            $b = Batch::lockForUpdate()->find($record->batch_id);
            if ($b) {
                $b->quantity_remaining = round(min($b->quantity_received, $b->quantity_remaining + $record->quantity_kg), 2);
                $b->save();
            }
            $record->delete();
        });

        return redirect()->route('vendor.waste')->with('success', 'Waste record undone. '.$text.' was added back to the batch.');
    }
}
