<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\SpoilageService;
use Illuminate\Http\Request;

class AlertsController extends Controller
{
    public function spoilage(Request $request)
    {
        $stock = SpoilageService::stock($request->user());
        $counts = [];
        foreach (['Critical', 'High', 'Moderate', 'Low'] as $l) {
            $counts[$l] = $stock->where('risk', $l)->count();
        }
        $urgent = $stock->whereIn('risk', ['Critical', 'High'])
            ->sortBy([fn ($a, $b) => SpoilageService::ORDER[$b->risk] <=> SpoilageService::ORDER[$a->risk], fn ($a, $b) => $a->daysLeft() <=> $b->daysLeft()])
            ->values();

        return view('vendor.alerts', compact('counts', 'urgent'));
    }

    public function priority(Request $request)
    {
        return view('vendor.priority', ['list' => SpoilageService::priority($request->user())]);
    }
}
