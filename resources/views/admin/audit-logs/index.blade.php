<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">Administrative Audit Log</h2>
            <p class="mt-1 text-sm text-gray-500">Read-only history of employee access, secretary assignments, and department configuration.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            <form method="GET" class="grid gap-3 rounded-xl border bg-white p-4 shadow-sm sm:grid-cols-[1fr_16rem_auto]">
                <label class="sr-only" for="audit-search">Search audit logs</label>
                <input id="audit-search" name="search" value="{{ request('search') }}" placeholder="Actor or action description" class="rounded-lg border-gray-300 text-sm">
                <label class="sr-only" for="audit-event">Event type</label>
                <select id="audit-event" name="event" class="rounded-lg border-gray-300 text-sm">
                    <option value="">All events</option>
                    @foreach($events as $event)
                        <option value="{{ $event }}" @selected(request('event') === $event)>{{ str($event)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Filter</button>
            </form>

            <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-3">Time</th>
                                <th class="px-5 py-3">Actor</th>
                                <th class="px-5 py-3">Event</th>
                                <th class="px-5 py-3">Description</th>
                                <th class="px-5 py-3">Changes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($logs as $log)
                                <tr class="align-top">
                                    <td class="whitespace-nowrap px-5 py-4 text-gray-600">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-gray-900">{{ $log->actor_name ?? 'System' }}</p>
                                        <p class="text-xs text-gray-500">{{ $log->actor_email }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-medium text-blue-700">{{ str($log->event)->replace('_', ' ')->title() }}</td>
                                    <td class="min-w-72 px-5 py-4 text-gray-700">{{ $log->description }}</td>
                                    <td class="min-w-80 px-5 py-4 text-xs text-gray-600">
                                        @if($log->before_values || $log->after_values)
                                            <details>
                                                <summary class="cursor-pointer font-medium text-gray-800">View recorded changes</summary>
                                                <div class="mt-2 grid gap-2 md:grid-cols-2">
                                                    <pre class="overflow-auto rounded bg-red-50 p-2">Before: {{ json_encode($log->before_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                    <pre class="overflow-auto rounded bg-green-50 p-2">After: {{ json_encode($log->after_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                </div>
                                            </details>
                                        @else
                                            <span class="text-gray-400">No field snapshot</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">No administrative events found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t px-5 py-4">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
