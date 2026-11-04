<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public const RANGES = ['today' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days', 'all' => 'All time'];

    public function index(Request $request)
    {
        $range = array_key_exists((string) $request->query('range'), self::RANGES) ? (string) $request->query('range') : 'today';
        $q = ActivityLog::query();

        if ($range === 'today') {
            $q->whereDate('created_at', today());
        } elseif ($range !== 'all') {
            $q->where('created_at', '>=', now()->subDays((int) $range)->startOfDay());
        }
        if (in_array($request->query('role'), ['admin', 'vendor'], true)) {
            $q->where('role', $request->query('role'));
        }
        if ($s = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($s) {
                $w->where('user_name', 'like', "%{$s}%")->orWhere('action', 'like', "%{$s}%");
            });
        }

        return view('admin.logs', ['logs' => $q->latest('id')->paginate(15)->withQueryString(), 'ranges' => self::RANGES, 'range' => $range]);
    }
}
