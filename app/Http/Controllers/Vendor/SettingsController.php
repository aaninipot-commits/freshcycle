<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SupportRequest;
use App\Services\SpoilageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    public function show(Request $request)
    {
        $stock = SpoilageService::stock($request->user());
        $levels = [];
        foreach (['Critical', 'High', 'Moderate', 'Low'] as $l) {
            $levels[$l] = $stock->where('risk', $l)->count();
        }

        return view('vendor.settings', [
            'levels' => $levels,
            'user' => $request->user(),
            'newReplies' => SupportRequest::where('user_id', $request->user()->id)->where('vendor_unread', true)->count(),
            'categories' => SupportRequest::CATEGORIES,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'warn_days' => 'required|integer|min:1|max:14',
            'critical_days' => 'required|integer|min:0|max:14|lte:warn_days',
        ], ['critical_days.lte' => 'The critical limit must be the same as or lower than the warning limit.']);

        $request->user()->update($data + [
            'notify_spoilage' => $request->boolean('notify_spoilage'),
            'notify_sales' => $request->boolean('notify_sales'),
            'notify_waste' => $request->boolean('notify_waste'),
        ]);
        $request->session()->forget('spoilage_checked');

        return back()->with('success', 'Settings saved.');
    }

    public function destroy(Request $request)
    {
        $request->validate(['password' => 'required|current_password'], ['password.current_password' => 'That password is not correct.']);
        $user = $request->user();
        ActivityLog::record($user, 'Deleted own account', $user->name, 'vendor');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $user->delete();

        return redirect()->route('landing')->with('banner', ['success', 'Your account and stall data were deleted.']);
    }
}
