<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800">
                Departments
            </h2>

```
        <a href="{{ route('admin.departments.create') }}"
           class="px-4 py-2 bg-blue-600 text-white rounded">
            Add Department
        </a>
    </div>
</x-slot>

<div class="p-6">
    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-100">
                <tr>
                    <th class="p-3 text-left">Name</th>
                    <th class="p-3 text-left">Code</th>
                    <th class="p-3 text-left">Working Hours</th>
                    <th class="p-3 text-left">Slot Duration</th>
                    <th class="p-3 text-left">Daily Limit</th>
                    <th class="p-3 text-left">Status</th>
                    <th class="p-3 text-left">Actions</th>
                </tr>
            </thead>

            <tbody>
            @forelse($departments as $department)
                <tr class="border-t">
                    <td class="p-3">{{ $department->name }}</td>
                    <td class="p-3">{{ $department->code }}</td>

                    <td class="p-3">
                        {{ $department->working_start }}
                        -
                        {{ $department->working_end }}
                    </td>

                    <td class="p-3">
                        {{ $department->slot_duration }} min
                    </td>

                    <td class="p-3">
                        {{ $department->max_appointments_per_day }}
                    </td>

                    <td class="p-3">
                        @if($department->status)
                            <span class="text-green-600">Active</span>
                        @else
                            <span class="text-red-600">Inactive</span>
                        @endif
                    </td>

                    <td class="p-3">
                        <a href="{{ route('admin.departments.edit',$department) }}"
                           class="text-blue-600">
                            Edit
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="p-4 text-center">
                        No departments found.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>

        <div class="p-4">
            {{ $departments->links() }}
        </div>
    </div>
</div>
```

</x-app-layout>
