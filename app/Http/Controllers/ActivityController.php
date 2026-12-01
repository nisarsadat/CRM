<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LoginHistory;
use App\Support\Pages;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('activity.view'), 403);
        $logs = ActivityLog::query()->with('user')->latest()->paginate(30)->withQueryString();

        return Inertia::render('Activity/Index', [
            'activities' => Pages::map($logs, fn (ActivityLog $log) => [
                'id' => $log->id,
                'user' => $log->user?->name,
                'action' => $log->action,
                'description' => $log->description,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toDateTimeString(),
            ]),
        ]);
    }

    public function logins()
    {
        abort_unless(request()->user()->hasPermission('activity.view'), 403);
        $rows = LoginHistory::query()->with('user')->latest('created_at')->paginate(30);

        return Inertia::render('Activity/Logins', [
            'logins' => Pages::map($rows, fn (LoginHistory $row) => [
                'id' => $row->id,
                'user' => $row->user?->name,
                'email' => $row->email,
                'successful' => $row->successful,
                'ip_address' => $row->ip_address,
                'created_at' => $row->created_at?->toDateTimeString(),
            ]),
        ]);
    }
}
