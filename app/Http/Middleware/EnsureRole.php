<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route($roles[0] === 'admin' ? 'admin.login' : 'login');
        }

        if (! in_array($user->role, $roles, true)) {
            return redirect()->route($user->homeRoute());
        }

        if ($user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('banner', ['danger', 'Your account is not active. Please contact the admin.']);
        }

        if ($user->must_change_password && ! $request->routeIs('password.force', 'password.force.update', 'logout')) {
            return redirect()->route('password.force');
        }

        return $next($request);
    }
}
