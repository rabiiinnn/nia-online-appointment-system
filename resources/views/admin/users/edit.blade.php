<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Edit Official Employee</h2>
    </x-slot>

    <div class="max-w-2xl mx-auto p-6">
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <label>Name</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="w-full border rounded p-2" required>
                @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full border rounded p-2" required>
                @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full border rounded p-2" placeholder="98XXXXXXXX">
                @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>New Password</label>
                <div x-data="{ showPassword: false }" class="relative">
                    <input :type="showPassword ? 'text' : 'password'" name="password" class="w-full border rounded p-2 pr-12" placeholder="Leave blank to keep current password">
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
                <label>Access Level</label>
                @php($currentRole = old('role', $user->roles->first()?->name ?? 'staff'))
                <select name="role" class="w-full border rounded p-2" required>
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
                <label>Department</label>
                <select name="department_id" class="w-full border rounded p-2">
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

            <div class="mb-4">
                <label>Position / Designation</label>
                <input type="text" name="designation" value="{{ old('designation', $user->designation) }}" class="w-full border rounded p-2" placeholder="Secretary, Section Officer, IT Officer" required>
                @error('designation') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4 rounded border border-blue-100 bg-blue-50 p-3 text-sm text-blue-900">
                Super admin can reset the password here because this demo system does not use public forgot-password email flow yet.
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
