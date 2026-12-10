<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceActivityController extends Controller
{
    public function index(Request $request): View
    {
        return view('workspace-activity.index', [
            'activities' => $request->user()->notifications()->latest()->paginate(25),
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $activity = $request->user()->notifications()->findOrFail($notification);
        $url = $activity->data['url'] ?? route('dashboard', [], false);

        abort_unless(
            is_string($url)
                && str_starts_with($url, '/')
                && ! str_starts_with($url, '//')
                && ! str_contains($url, "\r")
                && ! str_contains($url, "\n"),
            404
        );

        $activity->markAsRead();

        return redirect()->to($url);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
