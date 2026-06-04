<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Create Department
        </h2>
    </x-slot>

```
<div class="p-6">
    <form method="POST" action="{{ route('admin.departments.store') }}">
        @csrf

        <div class="mb-4">
            <label>Name</label>
            <input type="text" name="name" class="w-full border rounded p-2" required>
        </div>

        <div class="mb-4">
            <label>Code</label>
            <input type="text" name="code" class="w-full border rounded p-2">
        </div>

        <div class="mb-4">
            <label>Description</label>
            <textarea name="description" class="w-full border rounded p-2"></textarea>
        </div>

        <div class="mb-4">
            <label>Working Start</label>
            <input type="time" name="working_start" class="w-full border rounded p-2" required>
        </div>

        <div class="mb-4">
            <label>Working End</label>
            <input type="time" name="working_end" class="w-full border rounded p-2" required>
        </div>

        <div class="mb-4">
            <label>Slot Duration (minutes)</label>
            <select name="slot_duration" class="w-full border rounded p-2">
                <option value="15">15</option>
                <option value="20">20</option>
                <option value="30" selected>30</option>
                <option value="45">45</option>
                <option value="60">60</option>
            </select>
        </div>

        <div class="mb-4">
            <label>Maximum Appointments Per Day</label>
            <input type="number"
                   name="max_appointments_per_day"
                   value="20"
                   class="w-full border rounded p-2">
        </div>

        <div class="mb-4">
            <label>
                <input type="checkbox" name="status" value="1" checked>
                Active
            </label>
        </div>

        <button type="submit"
                class="px-4 py-2 bg-blue-600 text-white rounded">
            Save Department
        </button>
    </form>
</div>
```

</x-app-layout>
