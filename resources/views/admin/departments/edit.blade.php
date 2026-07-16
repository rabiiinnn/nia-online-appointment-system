<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800">Edit Department</h2>
            <p class="text-sm text-gray-500">{{ $department->name }}</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
                @include('admin.departments.partials.form', [
                    'department' => $department,
                    'action' => route('admin.departments.update', $department),
                    'method' => 'PATCH',
                    'submitLabel' => 'Update Department',
                ])
            </div>
        </div>
    </div>
</x-app-layout>
