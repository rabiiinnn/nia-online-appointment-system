<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800">My Availability</h2>
            <p class="text-sm text-gray-500">Control which generated appointment slots visitors and secretaries can use.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-green-800">{{ session('success') }}</div>
            @endif

            <section class="rounded-2xl border border-blue-100 bg-blue-50 p-5 text-sm text-blue-950">
                <p class="font-semibold">How availability affects appointments</p>
                <p class="mt-1">Use <strong>Available window</strong> to limit a day to specific hours. Use <strong>Blocked time</strong> for another commitment and <strong>Leave</strong> for absence. If a day has no entry, normal department hours are used.</p>
            </section>

            <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">Add schedule entry</h3>

                <form method="POST" action="{{ route('availability.store') }}" class="mt-5 grid gap-4 md:grid-cols-2 lg:grid-cols-5 lg:items-end">
                    @csrf
                    <div>
                        <label for="date" class="block text-sm font-medium text-gray-700">Date</label>
                        <input id="date" type="date" name="date" value="{{ old('date') }}" min="{{ today()->toDateString() }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label for="start_time" class="block text-sm font-medium text-gray-700">Start</label>
                        <input id="start_time" type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label for="end_time" class="block text-sm font-medium text-gray-700">End</label>
                        <input id="end_time" type="time" name="end_time" value="{{ old('end_time', '17:00') }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700">Entry type</label>
                        <select id="type" name="type" required class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                            <option value="available" @selected(old('type') === 'available')>Available window</option>
                            <option value="blocked" @selected(old('type', 'blocked') === 'blocked')>Blocked time</option>
                            <option value="leave" @selected(old('type') === 'leave')>Leave / absent</option>
                        </select>
                    </div>
                    <button class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Add to schedule</button>

                    <div class="md:col-span-2 lg:col-span-5">
                        <label for="reason" class="block text-sm font-medium text-gray-700">Reason / reference</label>
                        <input id="reason" type="text" name="reason" value="{{ old('reason') }}" maxlength="500" placeholder="Board meeting, field visit, annual leave…" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                    </div>
                </form>

                @if($errors->any())
                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif
            </section>

            <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">Upcoming schedule entries</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr><th class="px-6 py-3">Date</th><th class="px-6 py-3">Time</th><th class="px-6 py-3">Type</th><th class="px-6 py-3">Reason</th><th class="px-6 py-3 text-right">Action</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($availabilities as $availability)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $availability->date->format('d M Y') }}</td>
                                    <td class="px-6 py-4 text-gray-700">{{ \Carbon\Carbon::parse($availability->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($availability->end_time)->format('h:i A') }}</td>
                                    <td class="px-6 py-4">
                                        <span @class([
                                            'rounded-full px-3 py-1 text-xs font-medium',
                                            'bg-green-100 text-green-700' => $availability->type === 'available',
                                            'bg-amber-100 text-amber-800' => $availability->type === 'blocked',
                                            'bg-red-100 text-red-700' => $availability->type === 'leave',
                                        ])>{{ $availability->type === 'available' ? 'Available' : ucfirst($availability->type) }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">{{ $availability->reason ?: '—' }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <form method="POST" action="{{ route('availability.destroy', $availability) }}" onsubmit="return confirm('Remove this schedule entry?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-600 hover:underline">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-10 text-center text-gray-500">No future exceptions. Normal department hours are currently available.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
