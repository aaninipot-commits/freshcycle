<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\SupportMessage;
use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $requests = SupportRequest::with('messages')->where('user_id', $u->id)->latest('updated_at')->get();
        SupportRequest::where('user_id', $u->id)->where('vendor_unread', true)->update(['vendor_unread' => false]);

        return view('vendor.support', ['requests' => $requests, 'categories' => SupportRequest::CATEGORIES]);
    }

    public function store(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'category' => ['required', Rule::in(SupportRequest::CATEGORIES)],
            'subject' => 'required|string|max:80',
            'message' => 'required|string|max:2000',
        ], ['message.required' => 'Please describe what happened.']);

        $req = SupportRequest::create(['user_id' => $u->id, 'category' => $data['category'], 'subject' => $data['subject'], 'status' => 'open']);
        SupportMessage::create(['support_request_id' => $req->id, 'user_id' => $u->id, 'is_admin' => false, 'body' => $data['message']]);

        ActivityLog::record($u, 'Sent a support request');
        AppNotification::toAdmins('support', 'New support request from '.$u->stall_name, route('admin.support', ['id' => $req->id], false), 'admin_notify_support');

        return redirect()->route('vendor.support')->with('success', 'Your request was sent to the admin.');
    }

    public function reply(Request $request, SupportRequest $supportRequest)
    {
        $u = $request->user();
        abort_unless($supportRequest->user_id === $u->id, 403);
        $data = $request->validate(['body' => 'required|string|max:2000']);

        SupportMessage::create(['support_request_id' => $supportRequest->id, 'user_id' => $u->id, 'is_admin' => false, 'body' => $data['body']]);
        $supportRequest->update(['status' => 'open']);
        AppNotification::toAdmins('support', $u->stall_name.' replied to a support request', route('admin.support', ['id' => $supportRequest->id], false), 'admin_notify_support');

        return back()->with('success', 'Message sent.');
    }
}
