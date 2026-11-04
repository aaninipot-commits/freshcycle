<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\WasteRecord;
use App\Services\MovementService;
use App\Services\SpoilageService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $stock = SpoilageService::stock($u);
        $priority = SpoilageService::priority($u);
        $wasteToday = WasteRecord::with('batch')->where('user_id', $u->id)->whereDate('wasted_at', today())->get();

        return view('vendor.dashboard', [
            // Counted as batches (fruit entries). Amounts are shown per unit because kg and pieces cannot be added together.
            'inventoryCount' => $stock->count(),
            'inventoryTotals' => fmt_totals($stock->groupBy('unit')->map(fn ($g) => (float) $g->sum('quantity_remaining'))),
            'atRisk' => $stock->whereIn('risk', ['Critical', 'High'])->count(),
            'toSell' => $priority->whereIn('risk', ['Critical', 'High', 'Moderate'])->count(),
            'wasteCount' => $wasteToday->count(),
            'wasteTotals' => fmt_totals($wasteToday->groupBy(fn ($w) => $w->batch->unit)->map(fn ($g) => (float) $g->sum('quantity_kg'))),
            'top' => $priority->take(5),
            'recent' => MovementService::events($u)->take(6),
        ]);
    }
}
