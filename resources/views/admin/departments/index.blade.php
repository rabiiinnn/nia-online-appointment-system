<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800">Departments</h2>
                <p class="text-sm text-gray-500">Manage appointment departments, working hours, and slot limits.</p>
            </div>

            @can('create departments')
                <a href="{{ route('admin.departments.create') }}"
                   class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                    Add Department
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-50 border border-green-200 text-green-700 rounded-lg p-4">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white border border-gray-100 shadow-sm rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Name</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Code</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Working Hours</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Slot</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Daily Limit</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($departments as $department)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $department->name }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $department->code ?? 'N/A' }}</td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ \Carbon\Carbon::parse($department->working_start)->format('h:i A') }}
                                        -
                                        {{ \Carbon\Carbon::parse($department->working_end)->format('h:i A') }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $department->slot_duration }} min</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $department->max_appointments_per_day }}</td>
                                    <td class="px-4 py-3">
                                        @if($department->status)
                                            <span class="px-2.5 py-1 rounded-full bg-green-100 text-green-700 text-xs font-medium">Active</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-medium">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <a href="{{ route('admin.departments.show', $department) }}" class="text-blue-600 hover:underline">View</a>
                                            @can('edit departments')
                                                <a href="{{ route('admin.departments.edit', $department) }}" class="text-indigo-600 hover:underline">Edit</a>
                                            @endcan
                                            @can('delete departments')
                                                <form method="POST" action="{{ route('admin.departments.destroy', $department) }}" onsubmit="return confirm('Delete this department?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="text-red-600 hover:underline">Delete</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-gray-500">No departments found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-4 py-4 border-t border-gray-100">
                    {{ $departments->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
