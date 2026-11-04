<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Sale;
use App\Support\Units;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $today = Sale::with('batch.fruitType')->where('user_id', $u->id)->whereDate('sold_at', today())->get();
        $totals = $today->groupBy(fn ($s) => $s->batch->unit)->map(fn ($g) => (float) $g->sum('quantity_kg'));
        // Kilograms and bundles cannot be compared, so the best seller is the fruit with the most sales today.
        $perFruit = $today->groupBy(fn ($s) => $s->batch->fruit_type_id)->map(fn ($g) => ['name' => $g->first()->batch->fruitType->name, 'n' => $g->count()]);
        $most = (int) $perFruit->max('n');

        return view('vendor.sales', [
            'soldToday' => fmt_totals($totals),
            'transactions' => $today->count(),
            'bestSeller' => $most ? $perFruit->where('n', $most)->pluck('name')->sort()->implode(' & ') : '—',
            'bestCount' => $most,
            'sales' => Sale::with('batch.fruitType')->where('user_id', $u->id)->latest('sold_at')->latest('id')->paginate(15),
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
            'sold_at' => 'required|date',
        ], ['quantity_kg.required' => 'Enter how many were sold.']);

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
            Sale::create(['user_id' => $u->id, 'batch_id' => $b->id, 'quantity_kg' => $qty, 'remaining_after' => $b->quantity_remaining, 'sold_at' => Carbon::parse($data['sold_at'])]);
        });

        return redirect()->route('vendor.sales')->with('success', 'Sale saved. Remaining stock was updated.');
    }

    /** Undo a sale: the quantity goes back to the batch. */
    public function destroy(Request $request, Sale $sale)
    {
        abort_unless($sale->user_id === $request->user()->id, 403);
        $sale->load('batch');
        $text = fmt_qty($sale->quantity_kg, $sale->batch->unit ?? 'kg');

        DB::transaction(function () use ($sale) {
            $b = Batch::lockForUpdate()->find($sale->batch_id);
            if ($b) {
                $b->quantity_remaining = round(min($b->quantity_received, $b->quantity_remaining + $sale->quantity_kg), 2);
                $b->save();
            }
            $sale->delete();
        });

        return redirect()->route('vendor.sales')->with('success', 'Sale undone. '.$text.' was added back to the batch.');
    }
}
