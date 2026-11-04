<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        $user = Auth::user();

        return $user && ! $user->isAdmin() ? redirect()->route('vendor.dashboard') : view('auth.login');
    }

    public function showAdminLogin()
    {
        // A vendor who is still signed in can still open this page and sign in as admin.
        $user = Auth::user();

        return $user && $user->isAdmin() ? redirect()->route('admin.dashboard') : view('auth.admin-login');
    }

    public function login(Request $request)
    {
        return $this->attempt($request, 'vendor');
    }

    public function adminLogin(Request $request)
    {
        return $this->attempt($request, 'admin');
    }

    private function attempt(Request $request, string $role)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Incorrect email or password.']);
        }

        if ($user->role !== $role) {
            $msg = $role === 'admin'
                ? 'This sign-in is for admins only. Vendors please use the vendor log in page.'
                : 'This log in is for vendors. Admins please use the admin sign-in page.';

            return back()->withInput($request->only('email'))->withErrors(['email' => $msg]);
        }

        if ($user->status !== 'active') {
            $adminEmail = User::where('role', 'admin')->value('email') ?? 'the admin';
            $banner = match ($user->status) {
                'pending' => ['info', 'Your registration is waiting for admin approval. You can log in once it is approved.'],
                'rejected' => ['danger', 'Your registration was not approved'.($user->status_reason ? ': '.$user->status_reason : '.').' Please contact '.$adminEmail.'.'],
                default => ['danger', 'Your account is suspended. Please contact the admin at '.$adminEmail.'.'],
            };

            return back()->withInput($request->only('email'))->with('banner', $banner);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record($user, 'Logged in');

        return redirect()->route($user->homeRoute());
    }

    public function showRegister()
    {
        return Auth::check() ? redirect()->route(Auth::user()->homeRoute()) : view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'stall_name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'contact_number' => 'nullable|string|max:30',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $needsApproval = Setting::get('require_approval', '1') === '1';
        $user = User::create($data + [
            'role' => 'vendor',
            'status' => $needsApproval ? 'pending' : 'active',
            'warn_days' => (int) Setting::get('default_warn_days', 2),
            'critical_days' => (int) Setting::get('default_critical_days', 1),
        ]);

        ActivityLog::record($user, 'Registered a new account');
        AppNotification::toAdmins('user', 'New registration: '.$user->stall_name, route('admin.vendors.index', ['status' => 'pending'], false), 'admin_notify_registrations');

        if ($needsApproval) {
            return redirect()->route('login')->with('banner', ['success', 'Account created. The admin will review your stall soon. You can log in once it is approved.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('vendor.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    // ---- Forgot / reset password (the reset link is emailed; with MAIL_MAILER=log it is written to storage/logs/laravel.log)
    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        return back()->with('banner', ['success', 'If that email is registered, a reset link has been sent.']);
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|min:8|confirmed']);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('banner', ['success', 'Password updated. You can log in now.'])
            : back()->withErrors(['email' => 'This reset link is invalid or has expired.']);
    }
}
