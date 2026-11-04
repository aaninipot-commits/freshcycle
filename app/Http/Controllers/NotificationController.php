<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Services\SpoilageService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            SpoilageService::sync($user);
        }
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        $q = AppNotification::where('user_id', $user->id)->latest('id');
        $unread = AppNotification::where('user_id', $user->id)->whereNull('read_at')->count();
        if ($filter === 'unread') {
            $q->whereNull('read_at');
        }

        return view('notifications', ['items' => $q->paginate(15)->withQueryString(), 'filter' => $filter, 'unread' => $unread]);
    }

    /** Small JSON used by the bell icon to update itself without reloading the page. */
    public function poll(Request $request)
    {
        $uid = $request->user()->id;
        $unread = AppNotification::where('user_id', $uid)->whereNull('read_at')->count();

        return response()->json([
            'unread' => $unread,
            'label' => $unread > 9 ? '9+' : (string) $unread,
            'html' => view('partials.bell-items', ['bellItems' => AppNotification::where('user_id', $uid)->latest()->limit(4)->get()])->render(),
        ]);
    }

    public function open(Request $request, AppNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return redirect($notification->link ? url($notification->link) : route('notifications'));
    }

    public function readAll(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
