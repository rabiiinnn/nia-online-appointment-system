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
                            class="absolute inset-y-0 right-0 px-3 text-sm text-gray-500"
                            @click="showPassword = ! showPassword"
                            x-text="showPassword ? 'Hide' : 'View'">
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
