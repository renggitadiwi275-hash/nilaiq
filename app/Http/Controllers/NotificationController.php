<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request, \App\Services\DeadlineReminderService $reminders)
    {
        if ($request->user()->role === 'siswa') {
            $reminders->remind(\App\Models\Student::where('user_id', $request->user()->id)->first());
        }

        $notifications = AppNotification::where('user_id', $request->user()->id)
            ->when($request->query('status') === 'belum', fn ($q) => $q->whereNull('read_at'))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('notifications.index', compact('notifications'));
    }

    public function open(Request $request, AppNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if (! $notification->read_at) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return redirect($notification->link && str_starts_with($notification->link, '/') ? $notification->link : route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
