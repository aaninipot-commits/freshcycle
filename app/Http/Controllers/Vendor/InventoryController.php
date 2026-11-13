<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\ConditionLog;
use App\Models\FruitType;
use App\Services\MovementService;
use App\Support\Units;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\SpoilageService;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        SpoilageService::ageConditions($u);
        $show = in_array($request->query('show'), ['out', 'all'], true) ? $request->query('show') : 'in';
        $q = Batch::with('fruitType')->where('user_id', $u->id);
        if ($show === 'in') {
            $q->where('quantity_remaining', '>', 0);
        } elseif ($show === 'out') {
            $q->where('quantity_remaining', '<=', 0);
        }

        if ($s = trim((string) $request->query('q'))) {
            $num = preg_replace('/\D/', '', $s);
            $q->where(function ($w) use ($s, $num) {
                $w->whereHas('fruitType', fn ($f) => $f->where('name', 'like', "%{$s}%"));
                if ($num !== '') {
                    $w->orWhere('batch_no', (int) $num);
                }
            });
        }
        if ($request->filled('type')) {
            $q->where('fruit_type_id', $request->query('type'));
        }
        if ($request->filled('condition')) {
            $q->where('condition', $request->query('condition'));
        }

        return view('vendor.inventory', [
            'batches' => $q->orderBy('expected_spoilage_date')->orderBy('batch_no')->paginate(15)->withQueryString(),
            'types' => FruitType::availableTo($u)->orderBy('name')->get(),
            'show' => $show,
        ]);
    }

    public function history(Request $request)
    {
        $type = in_array($request->query('type'), ['received', 'sold', 'wasted'], true) ? $request->query('type') : null;
        $rows = MovementService::events($request->user(), $type, $request->query('q'));
        $page = max(1, (int) $request->query('page', 1));
        $items = new LengthAwarePaginator($rows->forPage($page, 20)->values(), $rows->count(), 20, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('vendor.history', ['items' => $items, 'type' => $type]);
    }

    public function update(Request $request, Batch $batch)
    {
        abort_unless($batch->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'quantity_received' => 'required|numeric|min:0.01|max:99999',
            'date_received' => 'required|date|before_or_equal:today',
            'shelf_life_days' => 'required|integer|min:1|max:365',
        ], ['date_received.before_or_equal' => 'The date received cannot be in the future.']);

        $used = round($batch->quantity_received - $batch->quantity_remaining, 2);
        $new = round((float) $data['quantity_received'], 2);
        if (Units::isWhole($batch->unit) && floor($new) != $new) {
            throw ValidationException::withMessages(['quantity_received' => 'Use a whole number of '.Units::many($batch->unit).'.']);
        }
        if ($new < $used) {
            throw ValidationException::withMessages(['quantity_received' => 'You already sold or wasted '.fmt_qty($used, $batch->unit).' from this batch, so the quantity cannot be lower than that.']);
        }

        $batch->update([
            'quantity_received' => $new,
            'quantity_remaining' => round($new - $used, 2),
            'date_received' => $data['date_received'],
            'shelf_life_days' => $data['shelf_life_days'],
            'expected_spoilage_date' => Carbon::parse($data['date_received'])->addDays((int) $data['shelf_life_days']),
        ]);

        return redirect()->route('vendor.inventory', ['show' => 'all'])->with('success', 'Batch '.$batch->label().' was updated.');
    }

    public function destroy(Request $request, Batch $batch)
    {
        abort_unless($batch->user_id === $request->user()->id, 403);
        $label = $batch->label();
        $batch->delete();

        return redirect()->route('vendor.inventory', ['show' => 'all'])->with('success', 'Batch '.$label.' and its sales and waste records were deleted.');
    }

    public function show(Request $request, Batch $batch)
    {
        abort_unless($batch->user_id === $request->user()->id, 403);
        SpoilageService::ageBatch($batch);
        $batch->load('fruitType', 'conditionLogs');

        return view('vendor.partials.batch-details', compact('batch'));
    }

    public function store(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'fruit_type_id' => ['required', Rule::exists('fruit_types', 'id')->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $u->id))],
            'quantity_received' => 'required|numeric|min:0.01|max:99999',
            'date_received' => 'required|date|before_or_equal:today',
            'shelf_life_days' => 'required|integer|min:1|max:365',
            'condition' => ['required', Rule::in(Batch::CONDITIONS)],
            'unit' => ['required', Rule::in(Units::keys())],
        ], [
            'quantity_received.required' => 'Enter the quantity.',
            'shelf_life_days.required' => 'Enter the estimated shelf life in days.',
            'date_received.before_or_equal' => 'The date received cannot be in the future.',
        ]);

        if (Units::isWhole($data['unit']) && floor((float) $data['quantity_received']) != (float) $data['quantity_received']) {
            throw ValidationException::withMessages(['quantity_received' => 'Use a whole number of '.Units::many($data['unit']).'.']);
        }

        $batch = Batch::create([
            'user_id' => $u->id,
            'unit' => $data['unit'],
            'fruit_type_id' => $data['fruit_type_id'],
            'batch_no' => ((int) Batch::where('user_id', $u->id)->max('batch_no')) + 1,
            'quantity_received' => $data['quantity_received'],
            'quantity_remaining' => $data['quantity_received'],
            'date_received' => $data['date_received'],
            'shelf_life_days' => $data['shelf_life_days'],
            'expected_spoilage_date' => \Carbon\Carbon::parse($data['date_received'])->addDays((int) $data['shelf_life_days']),
            'condition' => $data['condition'],
        ]);
        ConditionLog::create(['batch_id' => $batch->id, 'condition' => $batch->condition, 'note' => 'Batch received']);

        return redirect()->route('vendor.inventory')->with('success', 'Batch '.$batch->label().' added to your inventory.');
    }

    public function updateCondition(Request $request, Batch $batch)
    {
        abort_unless($batch->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'condition' => ['required', Rule::in(Batch::CONDITIONS)],
            'note' => 'nullable|string|max:120',
        ]);

        if ($data['condition'] !== $batch->condition) {
            $batch->update(['condition' => $data['condition']]);
            ConditionLog::create(['batch_id' => $batch->id, 'condition' => $data['condition'], 'note' => $data['note'] ?? null]);
        }
        $msg = 'Condition of Batch '.$batch->label().' is now '.$data['condition'].'.';
        if ($data['condition'] === 'Spoiled') {
            $msg .= ' Remember to record it in Waste Records.';
        }

        return redirect()->route('vendor.inventory')->with('success', $msg);
    }
}
