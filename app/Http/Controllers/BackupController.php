<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BackupController extends Controller
{
    public function index(BackupService $backups)
    {
        abort_unless(request()->user()->hasPermission('backups.manage'), 403);

        return Inertia::render('Backups/Index', [
            'backups' => $backups->list(),
            'database' => config('database.connections.mysql.database'),
        ]);
    }

    public function store(BackupService $backups)
    {
        abort_unless(request()->user()->hasPermission('backups.manage'), 403);

        try {
            $backups->create();
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('backups.created'));
    }

    public function download(string $filename, BackupService $backups)
    {
        abort_unless(request()->user()->hasPermission('backups.manage'), 403);

        return response()->download($backups->path($filename));
    }

    public function restore(Request $request, BackupService $backups)
    {
        abort_unless($request->user()->hasPermission('backups.manage'), 403);
        $data = $request->validate([
            'filename' => ['required', 'string'],
            'confirm' => ['required', 'string'],
        ]);

        if ($data['confirm'] !== config('database.connections.mysql.database')) {
            return back()->with('error', __('backups.confirm_failed'));
        }

        try {
            $backups->restore($data['filename']);
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('backups.restored'));
    }

    public function destroy(string $filename, BackupService $backups)
    {
        abort_unless(request()->user()->hasPermission('backups.manage'), 403);
        $backups->delete($filename);

        return back()->with('success', __('backups.deleted'));
    }
}
