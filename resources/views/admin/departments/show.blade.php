<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800">{{ $department->name }}</h2>
                <p class="text-sm text-gray-500">Department details and today&apos;s slots.</p>
            </div>
            <a href="{{ route('admin.departments.index') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-200 text-sm text-gray-700 hover:bg-gray-50">
                Back to Departments
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
                <div class="grid md:grid-cols-2 gap-5 text-sm">
                    <div>
                        <p class="text-gray-500">Code</p>
                        <p class="font-medium text-gray-900">{{ $department->code ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Status</p>
                        <p class="font-medium text-gray-900">{{ $department->status ? 'Active' : 'Inactive' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Working Hours</p>
                        <p class="font-medium text-gray-900">
                            {{ \Carbon\Carbon::parse($department->working_start)->format('h:i A') }}
                            -
                            {{ \Carbon\Carbon::parse($department->working_end)->format('h:i A') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-500">Slot Duration</p>
                        <p class="font-medium text-gray-900">{{ $department->slot_duration }} minutes</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Daily Limit</p>
                        <p class="font-medium text-gray-900">{{ $department->max_appointments_per_day }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Staff Members</p>
                        <p class="font-medium text-gray-900">{{ $department->staff->count() }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-gray-500">Description</p>
                        <p class="font-medium text-gray-900">{{ $department->description ?? 'N/A' }}</p>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
                <h3 class="font-semibold text-gray-900 mb-4">Today&apos;s Slots</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-2">
                    @forelse($slots as $slot)
                        <span class="px-3 py-2 rounded-lg text-center text-sm {{ $slot['available'] ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-400 line-through' }}">
                            {{ $slot['label'] }}
                        </span>
                    @empty
                        <p class="text-sm text-gray-500 col-span-full">No slots available for today.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
