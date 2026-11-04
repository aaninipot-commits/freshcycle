<?php

namespace App\Http\Middleware;

use App\Services\SpoilageService;
use Closure;
use Illuminate\Http\Request;

class SyncSpoilage
{
    /** Checks alerts and summaries at most once every 10 minutes per session. */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $request->isMethod('get') && ! $request->ajax() && now()->timestamp - (int) $request->session()->get('spoilage_checked', 0) > 600) {
            if ($user->isAdmin()) {
                SpoilageService::adminSummary($user);
            } else {
                SpoilageService::sync($user);
                SpoilageService::summaries($user);
            }
            $request->session()->put('spoilage_checked', now()->timestamp);
        }

        return $next($request);
    }
}
