<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    /** Change password from Settings (vendor and admin). */
    public function update(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed|different:current_password',
            '_modal' => 'nullable',
        ], ['current_password.current_password' => 'Your current password is not correct.']);

        $request->user()->update(['password' => $request->password, 'must_change_password' => false]);
        ActivityLog::record($request->user(), 'Changed password');

        return back()->with('success', 'Password changed.');
    }

    public function showForce()
    {
        return view('auth.change-password');
    }

    /** First login after the admin reset a password. */
    public function force(Request $request)
    {
        $request->validate(['password' => 'required|string|min:8|confirmed']);
        $request->user()->update(['password' => $request->password, 'must_change_password' => false]);
        ActivityLog::record($request->user(), 'Set a new password after a reset');

        return redirect()->route($request->user()->homeRoute())->with('success', 'Password updated.');
    }
}
