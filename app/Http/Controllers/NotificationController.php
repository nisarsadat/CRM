<?php

namespace App\Http\Controllers;

use App\Models\CrmNotification;
use App\Support\Pages;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);
        $notes = CrmNotification::query()
            ->where('user_id', $request->user()->id)
            ->when($request->input('status') === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($request->input('status') === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Notifications/Index', [
            'filters' => $request->only(['status']),
            'notifications' => Pages::map($notes, fn (CrmNotification $note) => $note->present()),
        ]);
    }

    public function read(CrmNotification $notification)
    {
        abort_unless($notification->user_id === request()->user()->id, 403);
        $notification->forceFill(['read_at' => $notification->read_at ?: now()])->save();

        return redirect($notification->href());
    }

    public function readAll(Request $request)
    {
        CrmNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back();
    }
}
