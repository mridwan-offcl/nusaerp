<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $items = AppNotification::where('user_id', $request->user()->id)->latest('id')->paginate(20);

        return view('notifications.index', compact('items'));
    }

    /** JSON untuk pembaruan real-time lonceng notifikasi. */
    public function feed(Request $request)
    {
        $q = AppNotification::where('user_id', $request->user()->id);

        return response()->json([
            'unread' => (clone $q)->whereNull('read_at')->count(),
            'items' => (clone $q)->latest('id')->limit(8)->get()->map(fn ($n) => [
                'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'body' => $n->body, 'read' => (bool) $n->read_at,
                'url' => route('notifications.open', $n), 'time' => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function open(Request $request, AppNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return redirect($notification->url ?: route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
