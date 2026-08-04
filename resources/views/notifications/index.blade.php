<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Notification history</h2>
                <p class="mt-1 text-sm text-gray-500">A permanent record of workflow updates delivered to your account.</p>
            </div>
            @if(auth()->user()->unreadNotifications()->whereNull('archived_at')->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                @forelse($notifications as $notification)
                    @php($data = $notification->data)
                    <div class="flex gap-4 border-b border-gray-100 px-5 py-4 last:border-0 {{ $notification->read_at ? '' : 'bg-blue-50/40' }}">
                        <span class="mt-2 h-2.5 w-2.5 flex-none rounded-full {{ $notification->read_at ? 'bg-gray-200' : (data_get($data, 'priority') === 'urgent' ? 'bg-red-600' : 'bg-blue-600') }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-gray-900">{{ data_get($data, 'title', 'System update') }}</p>
                                    <p class="mt-1 text-sm text-gray-600">{{ data_get($data, 'message', 'A record requires your attention.') }}</p>
                                    @if(data_get($data, 'appointment_code'))
                                        <p class="mt-1 text-xs font-semibold tracking-wide text-blue-700">{{ data_get($data, 'appointment_code') }}</p>
                                    @endif
                                </div>
                                <time class="text-xs text-gray-400" datetime="{{ $notification->created_at->toIso8601String() }}">
                                    {{ $notification->created_at->format('d M Y, h:i A') }}
                                </time>
                            </div>
                            <div class="mt-3 flex items-center gap-3">
                                <a href="{{ route('notifications.open', $notification->id) }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Open record</a>
                                @unless($notification->read_at)
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                        @csrf
                                        <button class="text-sm text-gray-500 hover:text-gray-800">Mark as read</button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-16 text-center">
                        <p class="font-medium text-gray-700">No notifications yet</p>
                        <p class="mt-1 text-sm text-gray-500">Appointment and meeting updates will appear here.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-5">{{ $notifications->links() }}</div>
        </div>
    </div>
</x-app-layout>
