<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Http\Request;

class VisitorMessageController extends Controller
{
    public function index()
    {
        $messages = ContactMessage::orderByRaw("status = 'new' desc")->latest()->paginate(15);

        return view('admin.visitor-messages', [
            'messages' => $messages,
            // vendor accounts that use the same email as a sender, so the admin can see who it is
            'accounts' => User::vendors()->whereIn('email', $messages->pluck('email')->all())->get()->keyBy(fn ($u) => strtolower($u->email)),
            'openCount' => SupportRequest::where('status', '!=', 'resolved')->count(),
            'newCount' => ContactMessage::where('status', 'new')->count(),
        ]);
    }

    public function handled(Request $request, ContactMessage $contactMessage)
    {
        $contactMessage->update(['status' => 'handled']);
        ActivityLog::record($request->user(), 'Marked a contact message from '.$contactMessage->name.' as handled');

        return back()->with('success', 'Message marked as handled.');
    }

    public function destroy(Request $request, ContactMessage $contactMessage)
    {
        $contactMessage->delete();
        ActivityLog::record($request->user(), 'Deleted a contact message from '.$contactMessage->name);

        return back()->with('success', 'Message deleted.');
    }
}