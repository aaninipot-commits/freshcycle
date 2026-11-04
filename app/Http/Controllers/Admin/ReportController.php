<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\User;
use App\Models\WasteRecord;
use App\Support\Period;
use App\Support\Units;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $key = Period::key($request->query('period'));
        [$start, $end] = Period::range($key);

        // Different units cannot be added together, so waste figures are shown for one unit at a time.
        $used = Batch::selectRaw('unit, COUNT(*) as c')->groupBy('unit')->orderByDesc('c')->pluck('c', 'unit');
        $unit = in_array($request->query('unit'), Units::keys(), true) ? $request->query('unit') : ($used->keys()->first() ?? 'kg');
        $unitOptions = collect($used->keys())->push($unit)->unique()->mapWithKeys(fn ($k) => [$k => Units::label($k)]);

        $received = (float) Batch::where('unit', $unit)->whereBetween('date_received', [$start->toDateString(), $end->toDateString()])->sum('quantity_received');
        $wasted = (float) WasteRecord::join('batches', 'batches.id', '=', 'waste_records.batch_id')->where('batches.unit', $unit)
            ->whereBetween('wasted_at', [$start, $end])->sum('waste_records.quantity_kg');

        $months = [];
        for ($i = 3; $i >= 0; $i--) {
            $m = Carbon::now()->startOfMonth()->subMonthsNoOverflow($i);
            $months[] = ['label' => $m->format('M'), 'count' => User::vendors()->whereBetween('created_at', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()])->count()];
        }

        $byFruit = WasteRecord::whereBetween('wasted_at', [$start, $end])
            ->join('batches', 'batches.id', '=', 'waste_records.batch_id')->where('batches.unit', $unit)
            ->join('fruit_types', 'fruit_types.id', '=', 'batches.fruit_type_id')
            ->groupBy('fruit_types.name')->selectRaw('fruit_types.name as name, SUM(waste_records.quantity_kg) as qty')
            ->orderByDesc('qty')->limit(4)->get();

        return view('admin.reports', [
            'periods' => Period::options(), 'key' => $key,
            'unit' => $unit, 'unitOptions' => $unitOptions, 'rangeText' => Period::describe($key, $start, $end),
            'totalVendors' => User::vendors()->whereIn('status', ['active', 'suspended'])->count(),
            'activeWeek' => User::vendors()->where('last_login_at', '>=', now()->subDays(7))->count(),
            'batches' => Batch::whereBetween('created_at', [$start, $end])->count(),
            'rate' => $received > 0 ? round($wasted / $received * 100, 1) : 0,
            'months' => $months, 'maxMonth' => max(1, collect($months)->max('count')),
            'byFruit' => $byFruit,
        ]);
    }
}
