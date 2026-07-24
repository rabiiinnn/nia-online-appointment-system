<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800">Internal Requests</h2>
                <p class="text-sm text-gray-500">Office-to-office meeting requests between employees and departments.</p>
            </div>

            <a href="{{ route('internal-requests.create') }}" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                New Internal Request
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-2 mb-6">
                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Incoming Pending</p>
                    <p class="text-3xl font-bold text-blue-600 mt-1">{{ $summary['incoming_pending'] }}</p>
                </div>
                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">Sent Pending</p>
                    <p class="text-3xl font-bold text-amber-600 mt-1">{{ $summary['sent_pending'] }}</p>
                </div>
            </div>

            <form method="GET" class="mb-6 flex flex-wrap gap-3 rounded-xl border bg-white p-4 shadow-sm">
                <select name="scope" class="rounded-lg border-gray-300 text-sm">
                    <option value="incoming" @selected($scope === 'incoming')>Incoming Requests</option>
                    <option value="sent" @selected($scope === 'sent')>Sent Requests</option>
                </select>

                <select name="status" class="rounded-lg border-gray-300 text-sm">
                    <option value="">All statuses</option>
                    @foreach(['pending', 'accepted', 'rescheduled', 'forwarded', 'completed', 'rejected'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>

                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Filter</button>
                <a href="{{ route('internal-requests.index') }}" class="rounded-lg border px-4 py-2 text-sm text-gray-600">Clear</a>
            </form>

            <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Subject</th>
                                <th class="px-4 py-3">From</th>
                                <th class="px-4 py-3">To</th>
                                <th class="px-4 py-3">Date & Time</th>
                                <th class="px-4 py-3">Priority</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($requests as $internalRequest)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $internalRequest->subject }}</td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $internalRequest->requester->name }}
                                        <div class="text-xs text-gray-400">{{ $internalRequest->requester->department?->name ?? 'No department' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $internalRequest->targetUser?->name ?? 'Department Desk' }}
                                        <div class="text-xs text-gray-400">{{ $internalRequest->targetDepartment->name }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $internalRequest->meeting_date->format('d M Y') }}
                                        <div class="text-xs text-gray-400">{{ $internalRequest->meeting_time ? \Carbon\Carbon::parse($internalRequest->meeting_time)->format('h:i A') : 'Time flexible' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ ucfirst($internalRequest->priority) }}</td>
                                    <td class="px-4 py-3">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $internalRequest->getStatusBadgeClass() }}">
                                            {{ ucfirst($internalRequest->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('internal-requests.show', $internalRequest) }}" class="text-blue-600 hover:underline">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-gray-500">No internal requests found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t px-4 py-3">
                    {{ $requests->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
