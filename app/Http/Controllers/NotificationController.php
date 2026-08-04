<?php

namespace App\Http\Controllers;

use App\Models\NotificationPreference;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()
            ->notifications()
            ->whereNull('archived_at')
            ->paginate(30);

        return view('notifications.index', compact('notifications'));
    }

    public function feed(Request $request)
    {
        $validated = $request->validate([
            'since' => ['nullable', 'date'],
        ]);

        $serverTime = now();
        $notifications = $request->user()
            ->notifications()
            ->whereNull('archived_at')
            ->where('created_at', '<=', $serverTime)
            ->limit(12)
            ->get();

        $since = isset($validated['since'])
            ? Carbon::parse($validated['since'])->subSecond()
            : null;

        $alertIds = $since
            ? $notifications
                ->filter(fn (DatabaseNotification $notification) => is_null($notification->read_at)
                    && $notification->created_at->gt($since)
                    && (bool) data_get($notification->data, 'audible', false)
                )
                ->pluck('id')
                ->values()
            : collect();

        $preference = $this->preference($request);

        return response()->json([
            'notifications' => $notifications->map(fn (DatabaseNotification $notification) => $this->serialize($notification)),
            'unread_count' => $request->user()
                ->unreadNotifications()
                ->whereNull('archived_at')
                ->count(),
            'alert_ids' => $alertIds,
            'server_time' => $serverTime->toIso8601String(),
            'settings' => $this->serializePreference($preference),
            'poll_seconds' => max(10, (int) config('appointments.notifications.poll_seconds', 20)),
        ]);
    }

    public function read(Request $request, string $notification)
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'unread_count' => $request->user()->unreadNotifications()->whereNull('archived_at')->count(),
            ]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function open(Request $request, string $notification)
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();
        $url = (string) data_get($record->data, 'url', route('dashboard', absolute: false));

        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            $url = route('dashboard', absolute: false);
        }

        return redirect($url);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->whereNull('archived_at')->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => 0]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function updatePreferences(Request $request)
    {
        $validated = $request->validate([
            'sound_enabled' => ['sometimes', 'boolean'],
            'vibration_enabled' => ['sometimes', 'boolean'],
            'browser_enabled' => ['sometimes', 'boolean'],
            'mute_action' => ['sometimes', Rule::in(['one_hour', 'tomorrow', 'unmute'])],
        ]);

        $preference = $this->preference($request);
        $preference->fill(collect($validated)->only([
            'sound_enabled',
            'vibration_enabled',
            'browser_enabled',
        ])->all());

        if (isset($validated['mute_action'])) {
            $preference->muted_until = match ($validated['mute_action']) {
                'one_hour' => now()->addHour(),
                'tomorrow' => now()->addDay()->startOfDay(),
                default => null,
            };
        }

        $preference->save();

        return response()->json([
            'settings' => $this->serializePreference($preference->fresh()),
        ]);
    }

    private function preference(Request $request): NotificationPreference
    {
        return $request->user()->notificationPreference()->firstOrCreate([], [
            'sound_enabled' => false,
            'vibration_enabled' => false,
            'browser_enabled' => false,
        ]);
    }

    private function serialize(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'title' => data_get($notification->data, 'title', 'System update'),
            'message' => data_get($notification->data, 'message', 'A record requires your attention.'),
            'priority' => data_get($notification->data, 'priority', 'information'),
            'audible' => (bool) data_get($notification->data, 'audible', false),
            'url' => data_get($notification->data, 'url', route('dashboard', absolute: false)),
            'appointment_code' => data_get($notification->data, 'appointment_code'),
            'read' => ! is_null($notification->read_at),
            'created_at' => $notification->created_at->toIso8601String(),
            'created_at_human' => $notification->created_at->diffForHumans(),
        ];
    }

    private function serializePreference(NotificationPreference $preference): array
    {
        return [
            'sound_enabled' => $preference->sound_enabled,
            'vibration_enabled' => $preference->vibration_enabled,
            'browser_enabled' => $preference->browser_enabled,
            'muted' => $preference->isMuted(),
            'muted_until' => $preference->muted_until?->toIso8601String(),
            'muted_until_human' => $preference->isMuted()
                ? $preference->muted_until->format('d M, h:i A')
                : null,
        ];
    }
}
