<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\SupportMessage;
use App\Models\SupportRequest;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'resolved' ? 'resolved' : 'open';
        $selected = $request->filled('id') ? SupportRequest::with('user')->find((int) $request->query('id')) : null;
        if ($selected) {
            $tab = $selected->status === 'resolved' ? 'resolved' : 'open';
        }

        $q = SupportRequest::with('user');
        $tab === 'open' ? $q->where('status', '!=', 'resolved') : $q->where('status', 'resolved');
        $list = $q->latest('updated_at')->get();

        $selected ??= $list->first();
        $selected?->load('messages');

        return view('admin.support', [
            'list' => $list, 'selected' => $selected, 'tab' => $tab,
            'openCount' => SupportRequest::where('status', '!=', 'resolved')->count(),
        ]);
    }

    public function reply(Request $request, SupportRequest $supportRequest)
    {
        $data = $request->validate(['body' => 'required|string|max:2000'], ['body.required' => 'Write a reply first.']);
        SupportMessage::create(['support_request_id' => $supportRequest->id, 'user_id' => $request->user()->id, 'is_admin' => true, 'body' => $data['body']]);
        $supportRequest->update(['status' => 'replied', 'vendor_unread' => true]);

        AppNotification::create([
            'user_id' => $supportRequest->user_id, 'type' => 'support',
            'message' => 'Admin replied to your support request', 'link' => route('vendor.support', [], false),
        ]);
        ActivityLog::record($request->user(), 'Replied to '.$supportRequest->user->stall_name.' ("'.$supportRequest->subject.'")');

        return redirect()->route('admin.support', ['id' => $supportRequest->id])->with('success', 'Reply sent to the vendor.');
    }

    public function resolve(Request $request, SupportRequest $supportRequest)
    {
        $supportRequest->update(['status' => 'resolved']);
        ActivityLog::record($request->user(), 'Resolved request from '.$supportRequest->user->stall_name);

        return redirect()->route('admin.support')->with('success', 'Request marked as resolved.');
    }

    public function reopen(Request $request, SupportRequest $supportRequest)
    {
        $supportRequest->update(['status' => 'open']);

        return redirect()->route('admin.support', ['id' => $supportRequest->id])->with('success', 'Request reopened.');
    }
}
