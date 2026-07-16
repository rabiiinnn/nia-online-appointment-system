@if($errors->any())
    <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
        <ul class="list-disc list-inside text-sm">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
            <input type="text" name="name" value="{{ old('name', $department?->name) }}" required
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Code</label>
            <input type="text" name="code" value="{{ old('code', $department?->code) }}" maxlength="10"
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
        <textarea name="description" rows="3" maxlength="500"
                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('description', $department?->description) }}</textarea>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Working Start *</label>
            <input type="time" name="working_start" value="{{ old('working_start', $department?->working_start) }}" required
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Working End *</label>
            <input type="time" name="working_end" value="{{ old('working_end', $department?->working_end) }}" required
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Slot Duration *</label>
            <select name="slot_duration" required
                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                @foreach([15, 20, 30, 45, 60] as $duration)
                    <option value="{{ $duration }}" {{ (int) old('slot_duration', $department?->slot_duration ?? 30) === $duration ? 'selected' : '' }}>
                        {{ $duration }} minutes
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Maximum Appointments Per Day *</label>
            <input type="number" name="max_appointments_per_day" min="1" max="100"
                   value="{{ old('max_appointments_per_day', $department?->max_appointments_per_day ?? 20) }}" required
                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" name="status" value="1"
               {{ old('status', $department?->status ?? true) ? 'checked' : '' }}
               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
        Active department
    </label>

    <div class="flex items-center justify-between border-t pt-5">
        <a href="{{ route('admin.departments.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
            {{ $submitLabel }}
        </button>
    </div>
</form>
