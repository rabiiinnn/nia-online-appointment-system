<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Edit Official Employee</h2>
    </x-slot>

    <div class="max-w-2xl mx-auto p-6">
        <form method="POST" action="{{ route('admin.users.update', $user) }}"
              x-data="{{ \Illuminate\Support\Js::from([
                  'role' => $currentRole ?? old('role', $user->roles->first()?->name ?? 'staff'),
                  'departmentId' => (string) old('department_id', $user->department_id),
              ]) }}">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" class="w-full border rounded p-2" required>
                @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="username" class="w-full border rounded p-2" required>
                @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label for="phone">Phone</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" class="w-full border rounded p-2" placeholder="98XXXXXXXX">
                @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label for="password">New Password</label>
                <div x-data="{ showPassword: false }" class="relative">
                    <input id="password" :type="showPassword ? 'text' : 'password'" name="password" autocomplete="new-password" class="w-full border rounded p-2 pr-12" placeholder="Leave blank to keep current password">
                    <button type="button"
                            class="absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            @click="showPassword = ! showPassword"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'">
                        <svg x-show="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 5.4A10.3 10.3 0 0 1 12 5.25c6 0 9.75 6.75 9.75 6.75a16.1 16.1 0 0 1-2.35 3.25M6.2 6.2A16.1 16.1 0 0 0 2.25 12S6 18.75 12 18.75c1.05 0 2.03-.2 2.94-.55" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 0 0 4.24 4.24" />
                        </svg>
                    </button>
                </div>
                <p class="text-sm text-gray-500 mt-1">Use this when an employee forgets their password. Leave blank if no password change is needed.</p>
                @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label for="role">Access Level</label>
                @php($currentRole = old('role', $user->roles->first()?->name ?? 'staff'))
                <select id="role" name="role" x-model="role" class="w-full border rounded p-2" required>
                    <option value="">Select access level</option>
                    @foreach($roles as $role => $label)
                        <option value="{{ $role }}" @selected($currentRole === $role)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                <p class="text-sm text-gray-500 mt-1">Access level controls system permissions. Designation below is the office job title.</p>
                @error('role') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label for="department_id">Department</label>
                <select id="department_id" name="department_id" x-model="departmentId" class="w-full border rounded p-2">
                    <option value="">Select Department</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id', $user->department_id) == $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
                <p class="text-sm text-gray-500 mt-1">
                    Required for department admins, reception desk, and employees. Optional only for super admin.
                </p>
                @error('department_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            @php($assignedOfficerIds = old('assigned_officer_ids', $user->secretaryOfficers->pluck('id')->all()))
            <div x-show="role === 'secretary'" x-cloak class="mb-4 rounded-xl border border-indigo-200 bg-indigo-50 p-4">
                <label for="assigned_officer_ids" class="font-medium text-indigo-950">Assigned Officer(s)</label>
                <p class="mt-1 text-sm text-indigo-800">Access is limited to appointments owned by these officers.</p>
                <select id="assigned_officer_ids" name="assigned_officer_ids[]" multiple size="6"
                        class="mt-3 w-full rounded-lg border-indigo-200 bg-white p-2"
                        :required="role === 'secretary'">
                    @foreach($officers as $officer)
                        <option value="{{ $officer->id }}"
                                :disabled="departmentId !== '{{ (string) $officer->department_id }}'"
                                @selected(in_array($officer->id, $assignedOfficerIds))>
                            {{ $officer->name }} — {{ $officer->designation ?: 'Officer' }} ({{ $officer->department?->name }})
                        </option>
                    @endforeach
                </select>
                @error('assigned_officer_ids') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                @php($savedAssignmentType = $user->secretaryOfficers->first()?->pivot?->assignment_type ?? 'primary')
                <label for="assignment_type" class="mt-4 block text-sm font-medium text-indigo-950">Coverage</label>
                <select id="assignment_type" name="assignment_type" class="mt-1 w-full rounded-lg border-indigo-200 bg-white p-2">
                    <option value="primary" @selected(old('assignment_type', $savedAssignmentType) === 'primary')>Primary secretary</option>
                    <option value="backup" @selected(old('assignment_type', $savedAssignmentType) === 'backup')>Backup secretary</option>
                </select>
            </div>

            <div class="mb-4">
                <label for="designation">Position / Designation</label>
                <input id="designation" type="text" name="designation" value="{{ old('designation', $user->designation) }}" class="w-full border rounded p-2" placeholder="Secretary, Section Officer, IT Officer" required>
                @error('designation') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4 rounded border border-blue-100 bg-blue-50 p-3 text-sm text-blue-900">
                Administrators may issue a temporary password through an approved channel. The employee should change it immediately after signing in.
            </div>

            <label class="mb-6 flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                <span>Active account</span>
            </label>

            <div class="flex items-center gap-3">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">
                    Update Employee
                </button>

                <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded border border-gray-300 text-gray-700">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</x-app-layout>
