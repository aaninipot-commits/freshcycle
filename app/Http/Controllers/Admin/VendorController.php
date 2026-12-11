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
        $password = $generated ? $this->tempPassword() : $data['password'];

        $vendor = User::create([
            'name' => $data['name'], 'stall_name' => $data['stall_name'], 'email' => $data['email'],
            'contact_number' => $data['contact_number'] ?? null, 'password' => $password,
            'role' => 'vendor', 'status' => 'active', 'must_change_password' => $generated,
            'warn_days' => (int) Setting::get('default_warn_days', 2),
            'critical_days' => (int) Setting::get('default_critical_days', 1),
        ]);
        ActivityLog::record($request->user(), 'Created account for '.$vendor->stall_name);

        if ($generated) {
            session()->put('temp_password', [
                'title' => 'Account created. Temporary password for',
                'name' => $vendor->name, 'password' => $password,
                'mail' => $this->sendTempPasswordEmail($vendor, $password, true),
            ]);
        }

        return redirect()->route('admin.vendors.show', $vendor)->with('success', 'Vendor account created.');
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
        $temp = $this->tempPassword();
        $vendor->update(['password' => $temp, 'must_change_password' => true]);
        ActivityLog::record($request->user(), 'Reset password for '.$vendor->name);

        // kept in the session (not a one-request flash) until the page shows it
        session()->put('temp_password', [
            'title' => 'Password reset successfully for',
            'name' => $vendor->name, 'password' => $temp,
            'mail' => $this->sendTempPasswordEmail($vendor, $temp, false),
        ]);

        return back();
    }

    public function destroy(Request $request, User $vendor)
    {
        $name = $vendor->stall_name;
        $vendor->delete();
        ActivityLog::record($request->user(), 'Deleted account of '.$name);

        return redirect()->route('admin.vendors.index')->with('success', $name.' and all of its records were deleted.');
    }

    /** A short, easy-to-type temporary password such as "Mango4821". */
    private function tempPassword(): string
    {
        $words = ['Mango', 'Banana', 'Apple', 'Orange', 'Grapes', 'Melon', 'Papaya', 'Guava', 'Lemon', 'Peach', 'Berry', 'Lanzones'];

        return $words[random_int(0, count($words) - 1)].random_int(1000, 9999);
    }

    /**
     * Emails the temporary password.
     *
     * @return array{sent: bool, text: string} what happened, so the admin page can show it
     */
    private function sendTempPasswordEmail(User $vendor, string $temp, bool $isNew): array
    {
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return ['sent' => false, 'text' => 'No email was sent because email is not set up on this computer yet. Give this password to the vendor directly.'];
        }

        try {
            $url = route('login');
            $html = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#222;line-height:1.5">'
                .'<h2 style="color:#E8620A;margin:0 0 12px">FreshCycle</h2>'
                .'<p>Hello '.e($vendor->name).',</p>'
                .'<p>'.($isNew ? 'An account was created for you.' : 'The admin reset your password.').' Use this temporary password to log in:</p>'
                .'<p style="font-size:24px;font-weight:bold;letter-spacing:1px;background:#FDE8D8;display:inline-block;padding:10px 20px;border-radius:8px">'.e($temp).'</p>'
                .'<p>Log in here: <a href="'.e($url).'">'.e($url).'</a><br>Right after you log in you will be asked to choose your own new password.</p>'
                .'<p style="color:#777;font-size:13px">If you did not expect this email, please contact the FreshCycle admin.</p></div>';

            Mail::html($html, function ($m) use ($vendor) {
                $m->to($vendor->email, $vendor->name)->subject('Your FreshCycle temporary password');
            });

            return ['sent' => true, 'text' => 'The password was also emailed to '.$vendor->email.'.'];
        } catch (\Throwable $e) {
            report($e);

            return ['sent' => false, 'text' => 'The email could not be sent ('.Str::limit($e->getMessage(), 140).'). Give this password to the vendor directly.'];
        }
    }
}