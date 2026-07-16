<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800">Create Department</h2>
            <p class="text-sm text-gray-500">Add a department and define appointment availability rules.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
                @include('admin.departments.partials.form', [
                    'department' => null,
                    'action' => route('admin.departments.store'),
                    'method' => 'POST',
                    'submitLabel' => 'Create Department',
                ])
            </div>
        </div>
    </div>
</x-app-layout>
