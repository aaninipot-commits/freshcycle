<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    public const CATEGORIES = ['Forgot password', 'Cannot log in', 'Account not approved yet', 'Other'];

    /** Contact Support form on the landing page (works without logging in). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'message' => 'required|string|max:2000',
        ], ['message.required' => 'Please describe your problem.']);

        ContactMessage::create($data + ['status' => 'new']);

        AppNotification::toAdmins(
            'support',
            'New contact message from '.$data['name'].' ('.$data['category'].')',
            route('admin.support.visitors', [], false),
            'admin_notify_support'
        );

        return redirect()->route('landing')->with('banner', ['success', 'Your message was sent to the admin. They will reply to '.$data['email'].'.']);
    }
}
