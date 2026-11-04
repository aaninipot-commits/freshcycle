<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Sale;
use App\Models\WasteRecord;
use App\Support\Period;
use App\Support\Units;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $key = Period::key($request->query('period'));
        [$start, $end] = Period::range($key);

        // Different units cannot be added together, so a report shows one unit at a time.
        $used = Batch::where('user_id', $u->id)->selectRaw('unit, COUNT(*) as c')->groupBy('unit')->orderByDesc('c')->pluck('c', 'unit');
        $unit = in_array($request->query('unit'), Units::keys(), true) ? $request->query('unit') : ($used->keys()->first() ?? 'kg');
        $unitOptions = collect($used->keys())->push($unit)->unique()->mapWithKeys(fn ($k) => [$k => Units::label($k)]);

        $received = (float) Batch::where('user_id', $u->id)->where('unit', $unit)
            ->whereBetween('date_received', [$start->toDateString(), $end->toDateString()])->sum('quantity_received');
        $sold = (float) Sale::where('sales.user_id', $u->id)->join('batches', 'batches.id', '=', 'sales.batch_id')
            ->where('batches.unit', $unit)->whereBetween('sold_at', [$start, $end])->sum('sales.quantity_kg');
        $wastedQuery = WasteRecord::where('waste_records.user_id', $u->id)->join('batches', 'batches.id', '=', 'waste_records.batch_id')
            ->where('batches.unit', $unit)->whereBetween('wasted_at', [$start, $end]);
        $wasted = (float) (clone $wastedQuery)->sum('waste_records.quantity_kg');

        $records = (clone $wastedQuery)->get(['waste_records.wasted_at', 'waste_records.quantity_kg']);
        $trend = [];
        foreach (Period::buckets($key, $start, $end) as $bk) {
            $trend[] = [
                'label' => $bk['label'],
                'qty' => (float) $records->filter(fn ($r) => $r->wasted_at->between($bk['start'], $bk['end']))->sum('quantity_kg'),
            ];
        }

        $byFruit = WasteRecord::where('waste_records.user_id', $u->id)->whereBetween('wasted_at', [$start, $end])
            ->join('batches', 'batches.id', '=', 'waste_records.batch_id')->where('batches.unit', $unit)
            ->join('fruit_types', 'fruit_types.id', '=', 'batches.fruit_type_id')
            ->groupBy('fruit_types.name')->selectRaw('fruit_types.name as name, SUM(waste_records.quantity_kg) as qty')
            ->orderByDesc('qty')->limit(4)->get();

        return view('vendor.reports', [
            'periods' => Period::options(), 'key' => $key,
            'unit' => $unit, 'unitOptions' => $unitOptions, 'rangeText' => Period::describe($key, $start, $end),
            'received' => $received, 'sold' => $sold, 'wasted' => $wasted,
            'rate' => $received > 0 ? round($wasted / $received * 100, 1) : 0,
            'trend' => $trend, 'maxTrend' => max(1, collect($trend)->max('qty')),
            'byFruit' => $byFruit,
        ]);
    }
}
