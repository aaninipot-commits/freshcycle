<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'active', 'suspended'], true) ? $request->query('status') : null;
        $q = User::vendors();
        if ($status) {
            $q->where('status', $status);
        }
        if ($s = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($s) {
                $w->where('stall_name', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%");
            });
        }
        match ($request->query('sort')) {
            'oldest' => $q->oldest(),
            'name' => $q->orderBy('stall_name'),
            default => $q->latest(),
        };

        return view('admin.vendors', [
            'vendors' => $q->paginate(10)->withQueryString(),
            'status' => $status,
            'counts' => [
                'all' => User::vendors()->count(),
                'pending' => User::vendors()->where('status', 'pending')->count(),
                'active' => User::vendors()->where('status', 'active')->count(),
                'suspended' => User::vendors()->where('status', 'suspended')->count(),
            ],
        ]);
    }

    public function show(User $vendor)
    {
        abort_unless($vendor->role === 'vendor', 404);

        return view('admin.vendor-show', [
            'vendor' => $vendor,
            'batchCount' => $vendor->batches()->count(),
            'fruitCount' => Batch::where('user_id', $vendor->id)->distinct()->count('fruit_type_id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'stall_name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'contact_number' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:8',
        ]);

        $generated = empty($data['password']);
        $password = $generated ? Str::password(10, symbols: false) : $data['password'];

        $vendor = User::create([
            'name' => $data['name'], 'stall_name' => $data['stall_name'], 'email' => $data['email'],
            'contact_number' => $data['contact_number'] ?? null, 'password' => $password,
            'role' => 'vendor', 'status' => 'active', 'must_change_password' => $generated,
            'warn_days' => (int) Setting::get('default_warn_days', 2),
            'critical_days' => (int) Setting::get('default_critical_days', 1),
        ]);
        ActivityLog::record($request->user(), 'Created account for '.$vendor->stall_name);

        return redirect()->route('admin.vendors.show', $vendor)->with('success', 'Vendor account created.'.($generated ? ' Temporary password: '.$password.' (the vendor must choose a new one at first login).' : ''));
    }

    public function approve(Request $request, User $vendor)
    {
        $vendor->update(['status' => 'active', 'status_reason' => null]);
        ActivityLog::record($request->user(), 'Approved '.$vendor->stall_name);

        return back()->with('success', $vendor->stall_name.' was approved and can now log in.');
    }

    public function reject(Request $request, User $vendor)
    {
        $data = $request->validate(['reason' => 'required|string|max:150']);
        $vendor->update(['status' => 'rejected', 'status_reason' => $data['reason']]);
        ActivityLog::record($request->user(), 'Rejected registration of '.$vendor->stall_name);

        return redirect()->route('admin.vendors.index')->with('success', 'Registration of '.$vendor->stall_name.' was rejected.');
    }

    public function suspend(Request $request, User $vendor)
    {
        $data = $request->validate(['reason' => 'required|string|max:150']);
        $vendor->update(['status' => 'suspended', 'status_reason' => $data['reason']]);
        ActivityLog::record($request->user(), 'Suspended '.$vendor->stall_name);

        return back()->with('success', $vendor->stall_name.' was suspended.');
    }

    public function reactivate(Request $request, User $vendor)
    {
        $vendor->update(['status' => 'active', 'status_reason' => null]);
        ActivityLog::record($request->user(), 'Reactivated '.$vendor->stall_name);

        return back()->with('success', $vendor->stall_name.' is active again.');
    }

    public function resetPassword(Request $request, User $vendor)
    {
        $temp = Str::password(10, symbols: false);
        $vendor->update(['password' => $temp, 'must_change_password' => true]);
        ActivityLog::record($request->user(), 'Reset password for '.$vendor->name);

        try {
            Mail::raw("Hello {$vendor->name},\n\nThe FreshCycle admin reset your password.\nTemporary password: {$temp}\nYou will be asked to choose a new password when you log in.", function ($m) use ($vendor) {
                $m->to($vendor->email)->subject('Your FreshCycle temporary password');
            });
        } catch (\Throwable $e) {
            // Mail is not configured; the admin can pass the temporary password on directly.
        }

        return back()->with('success', 'Password reset for '.$vendor->name.'. Temporary password: '.$temp.' (also emailed if mail is set up). They must change it at next login.');
    }

    public function destroy(Request $request, User $vendor)
    {
        $name = $vendor->stall_name;
        $vendor->delete();
        ActivityLog::record($request->user(), 'Deleted account of '.$name);

        return redirect()->route('admin.vendors.index')->with('success', $name.' and all of its records were deleted.');
    }
}
