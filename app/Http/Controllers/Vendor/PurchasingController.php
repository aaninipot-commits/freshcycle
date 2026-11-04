<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Sale;
use App\Models\WasteRecord;
use Illuminate\Http\Request;

class PurchasingController extends Controller
{
    public const PERIODS = ['14' => 'Last 2 weeks', '28' => 'Last 4 weeks', '56' => 'Last 8 weeks'];

    public function index(Request $request)
    {
        $u = $request->user();
        $period = array_key_exists((string) $request->query('period'), self::PERIODS) ? (string) $request->query('period') : '28';
        $from = now()->subDays((int) $period)->startOfDay();

        $groups = Batch::with('fruitType')->where('user_id', $u->id)->where('date_received', '>=', $from)->get()->groupBy(fn ($b) => $b->fruit_type_id.'|'.$b->unit);
        $rows = [];

        foreach ($groups as $batches) {
            $ids = $batches->pluck('id');
            $bought = (float) $batches->sum('quantity_received');
            $sold = (float) Sale::whereIn('batch_id', $ids)->sum('quantity_kg');
            $wasted = (float) WasteRecord::whereIn('batch_id', $ids)->sum('quantity_kg');
            $rate = $bought > 0 ? $wasted / $bought * 100 : 0;
            $deliveries = max(1, $batches->count());
            $avg = $bought / $deliveries;

            if ($rate >= 25) {
                $advice = 'Buy less';
                $suggest = max(1, round($avg - ($wasted / $deliveries) * 0.8));
            } elseif ($rate < 10 && $bought > 0 && $sold >= $bought * 0.9) {
                $advice = 'Buy more';
                $suggest = round($avg * 1.2);
            } else {
                $advice = 'Keep same';
                $suggest = round($avg);
            }

            $rows[] = [
                'fruit' => $batches->first()->fruitType->name,
                'unit' => $batches->first()->unit,
                'bought' => $bought, 'sold' => $sold, 'wasted' => $wasted, 'rate' => $rate,
                'avg' => $avg, 'deliveries' => $deliveries, 'suggest' => $suggest, 'advice' => $advice,
            ];
        }
        usort($rows, fn ($a, $b) => $b['rate'] <=> $a['rate']);

        $tip = collect($rows)->firstWhere('advice', 'Buy less');

        return view('vendor.purchasing', [
            'rows' => $rows,
            'period' => $period,
            'periods' => self::PERIODS,
            'tip' => $tip,
            'summary' => [
                'less' => collect($rows)->where('advice', 'Buy less')->count(),
                'same' => collect($rows)->where('advice', 'Keep same')->count(),
                'more' => collect($rows)->where('advice', 'Buy more')->count(),
            ],
        ]);
    }
}
