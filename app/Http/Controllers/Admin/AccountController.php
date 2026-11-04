<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function profile(Request $request)
    {
        return view('admin.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email,'.$request->user()->id,
            'contact_number' => 'nullable|string|max:30',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'avatar.image' => 'The picture must be a JPG, PNG or WEBP image.',
            'avatar.mimes' => 'The picture must be a JPG, PNG or WEBP image.',
            'avatar.max' => 'The picture must be 2 MB or smaller.',
            'avatar.uploaded' => 'The picture could not be uploaded. Try a smaller image (2 MB or less).',
        ]);
        $user = $request->user();
        $user->update(['name' => $data['name'], 'email' => $data['email'], 'contact_number' => $data['contact_number'] ?? null]);
        if ($request->boolean('remove_avatar')) {
            $user->removeAvatar();
        }
        if ($request->hasFile('avatar')) {
            $user->storeAvatar($request->file('avatar'));
        }
        ActivityLog::record($request->user(), 'Updated admin profile');

        return redirect()->route('admin.profile')->with('success', 'Profile updated.');
    }

    public function settings()
    {
        return view('admin.settings', [
            'warn' => Setting::get('default_warn_days', 2),
            'critical' => Setting::get('default_critical_days', 1),
            'approval' => Setting::get('require_approval', '1') === '1',
            'nReg' => Setting::get('admin_notify_registrations', '1') === '1',
            'nSupport' => Setting::get('admin_notify_support', '1') === '1',
            'nWeekly' => Setting::get('admin_notify_weekly', '0') === '1',
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'default_warn_days' => 'required|integer|min:1|max:14',
            'default_critical_days' => 'required|integer|min:0|max:14|lte:default_warn_days',
        ], ['default_critical_days.lte' => 'The critical limit must be the same as or lower than the warning limit.']);

        Setting::put('default_warn_days', $data['default_warn_days']);
        Setting::put('default_critical_days', $data['default_critical_days']);
        Setting::put('require_approval', $request->boolean('require_approval') ? '1' : '0');
        Setting::put('admin_notify_registrations', $request->boolean('admin_notify_registrations') ? '1' : '0');
        Setting::put('admin_notify_support', $request->boolean('admin_notify_support') ? '1' : '0');
        Setting::put('admin_notify_weekly', $request->boolean('admin_notify_weekly') ? '1' : '0');
        ActivityLog::record($request->user(), 'Updated system settings');
        $request->session()->forget('spoilage_checked');

        return back()->with('success', 'Settings saved.');
    }
}
