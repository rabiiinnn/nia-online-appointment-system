<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800">Internal Request</h2>
            <p class="text-sm text-gray-500">{{ $internalRequest->subject }}</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 rounded-xl border bg-white shadow-sm">
                    <div class="border-b px-6 py-4 flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $internalRequest->subject }}</h3>
                            <p class="text-sm text-gray-500">Created {{ $internalRequest->created_at->format('d M Y, h:i A') }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-medium {{ $internalRequest->getStatusBadgeClass() }}">
                            {{ ucfirst($internalRequest->status) }}
                        </span>
                    </div>

                    <div class="p-6 space-y-5">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-xs uppercase text-gray-400">Requested By</p>
                                <p class="font-medium text-gray-900">{{ $internalRequest->requester->name }}</p>
                                <p class="text-sm text-gray-500">{{ $internalRequest->requester->department?->name ?? 'No department' }}</p>
                            </div>

                            <div>
                                <p class="text-xs uppercase text-gray-400">Target</p>
                                <p class="font-medium text-gray-900">{{ $internalRequest->targetUser?->name ?? 'Department Desk / Secretary' }}</p>
                                <p class="text-sm text-gray-500">{{ $internalRequest->targetDepartment->name }}</p>
                            </div>

                            <div>
                                <p class="text-xs uppercase text-gray-400">Preferred Schedule</p>
                                <p class="font-medium text-gray-900">{{ $internalRequest->meeting_date->format('d M Y') }}</p>
                                <p class="text-sm text-gray-500">{{ $internalRequest->meeting_time ? \Carbon\Carbon::parse($internalRequest->meeting_time)->format('h:i A') : 'Time flexible' }}</p>
                            </div>

                            <div>
                                <p class="text-xs uppercase text-gray-400">Priority</p>
                                <p class="font-medium text-gray-900">{{ ucfirst($internalRequest->priority) }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-400 mb-1">Agenda / Reason</p>
                            <div class="rounded-lg bg-gray-50 p-4 text-sm text-gray-700 whitespace-pre-line">{{ $internalRequest->agenda }}</div>
                        </div>

                        @if($internalRequest->remarks)
                            <div>
                                <p class="text-xs uppercase text-gray-400 mb-1">Latest Remarks</p>
                                <div class="rounded-lg bg-blue-50 p-4 text-sm text-blue-900 whitespace-pre-line">{{ $internalRequest->remarks }}</div>
                                @if($internalRequest->responder)
                                    <p class="text-xs text-gray-400 mt-2">By {{ $internalRequest->responder->name }} at {{ $internalRequest->responded_at?->format('d M Y, h:i A') }}</p>
                                @endif
                            </div>
                        @endif

                        <div>
                            <p class="text-xs uppercase text-gray-400 mb-3">Request Timeline</p>
                            <div class="divide-y rounded-lg border bg-white">
                                @forelse($internalRequest->activities as $activity)
                                    <div class="p-4">
                                        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $activity->title }}</p>
                                                @if($activity->description)
                                                    <p class="text-sm text-gray-600 whitespace-pre-line">{{ $activity->description }}</p>
                                                @endif
                                                <p class="mt-1 text-xs text-gray-400">
                                                    By {{ $activity->actor?->name ?? 'System' }}
                                                </p>
                                            </div>
                                            <p class="text-xs text-gray-400">
                                                {{ $activity->created_at->format('d M Y, h:i A') }}
                                            </p>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-4 text-sm text-gray-500">
                                        No timeline activity recorded yet.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    @if($canManage && ! in_array($internalRequest->status, ['completed', 'rejected'], true))
                        <div class="rounded-xl border bg-white p-5 shadow-sm">
                            <h3 class="font-semibold text-gray-900 mb-3">Decision</h3>

                            <form method="POST" action="{{ route('internal-requests.status', $internalRequest) }}" class="space-y-3">
                                @csrf
                                <select name="status" required class="w-full rounded-lg border-gray-300 text-sm">
                                    @if($internalRequest->status === 'accepted')
                                        <option value="completed">Mark Completed</option>
                                    @else
                                        <option value="accepted">Accept</option>
                                    @endif
                                    <option value="rejected">Reject</option>
                                </select>

                                <textarea name="remarks" rows="3" placeholder="Remarks, decision notes, or reason" class="w-full rounded-lg border-gray-300 text-sm"></textarea>

                                <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                    Save Decision
                                </button>
                            </form>
                        </div>

                        <div class="rounded-xl border bg-white p-5 shadow-sm">
                            <h3 class="font-semibold text-gray-900 mb-3">Reschedule</h3>

                            <form method="POST" action="{{ route('internal-requests.reschedule', $internalRequest) }}" class="space-y-3">
                                @csrf
                                <x-appointment-slot-picker
                                    :slots-url="route('internal-requests.slots', $internalRequest)"
                                    :selected-date="old('meeting_date', $internalRequest->meeting_date->toDateString())"
                                    :selected-time="old('meeting_time', $internalRequest->meeting_time ? \Carbon\Carbon::parse($internalRequest->meeting_time)->format('H:i') : '')"
                                    date-name="meeting_date"
                                    time-name="meeting_time"
                                    date-label="New meeting date"
                                    time-label="Generated meeting slots"
                                />
                                <textarea name="remarks" rows="3" placeholder="Reason or suggested timing note" required class="w-full rounded-lg border-gray-300 text-sm"></textarea>

                                <button class="w-full rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700">
                                    Reschedule
                                </button>
                            </form>
                        </div>

                        <div class="rounded-xl border bg-white p-5 shadow-sm">
                            <h3 class="font-semibold text-gray-900 mb-3">Forward Within Department</h3>

                            <form method="POST" action="{{ route('internal-requests.forward', $internalRequest) }}" class="space-y-3">
                                @csrf
                                <select name="target_user_id" required class="w-full rounded-lg border-gray-300 text-sm">
                                    <option value="">Choose employee</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}">
                                            {{ $employee->name }}{{ $employee->designation ? ' - '.$employee->designation : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <textarea name="remarks" rows="3" placeholder="Forwarding remarks" required class="w-full rounded-lg border-gray-300 text-sm"></textarea>

                                <button class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                    Forward
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-xl border bg-white p-5 text-sm text-gray-600 shadow-sm">
                            You can view this request, but no action is available for your account.
                        </div>
                    @endif

                    <a href="{{ route('internal-requests.index') }}" class="block text-center rounded-lg border bg-white px-4 py-2 text-sm text-gray-600 hover:bg-gray-50">
                        Back to Requests
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
