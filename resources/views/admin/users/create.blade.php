<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Add Official Employee</h2>
    </x-slot>

    <div class="max-w-2xl mx-auto p-6">

        <form method="POST"
              action="{{ route('admin.users.store') }}">

            @csrf

            <div class="mb-4">
                <label>Name</label>

                <input type="text"
                       name="name"
                       value="{{ old('name') }}"
                       class="w-full border rounded p-2"
                       required>
                @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Email</label>

                <input type="email"
                       name="email"
                       value="{{ old('email') }}"
                       class="w-full border rounded p-2"
                       required>
                @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Phone</label>

                <input type="text"
                       name="phone"
                       value="{{ old('phone') }}"
                       class="w-full border rounded p-2"
                       placeholder="98XXXXXXXX">
                @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Password</label>

                <div x-data="{ showPassword: false }" class="relative">
                    <input :type="showPassword ? 'text' : 'password'"
                           name="password"
                           class="w-full border rounded p-2 pr-12"
                           required>
                    <button type="button"
                            class="absolute inset-y-0 right-0 px-3 text-sm text-gray-500"
                            @click="showPassword = ! showPassword"
                            x-text="showPassword ? 'Hide' : 'View'">
                    </button>
                </div>
                @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Access Level</label>

                <select name="role"
                        class="w-full border rounded p-2"
                        required>
                    <option value="">Select access level</option>
                    @foreach($roles as $role => $label)
                        <option value="{{ $role }}" @selected(old('role', 'staff') === $role)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                <p class="text-sm text-gray-500 mt-1">Access level controls what this employee can see and manage in the system.</p>
                @error('role') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Department</label>

                <select name="department_id"
                        class="w-full border rounded p-2"
                        required>

                    <option value="">
                        Select Department
                    </option>

                    @foreach($departments as $department)

                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>
                            {{ $department->name }}
                        </option>

                    @endforeach

                </select>
                <p class="text-sm text-gray-500 mt-1">Required for department admins, reception desk, and employees. Optional only for super admin.</p>
                @error('department_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Position / Designation</label>

                <input type="text"
                       name="designation"
                       value="{{ old('designation') }}"
                       class="w-full border rounded p-2"
                       placeholder="Secretary, Section Officer, IT Officer"
                       required>
                @error('designation') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4 rounded border border-blue-100 bg-blue-50 p-3 text-sm text-blue-900">
                Super admin creates accounts and shares the email/password with employees. Employees can later use their dashboard based on this access level.
            </div>

            <button type="submit"
                    class="bg-blue-600 text-white px-4 py-2 rounded">

                Save Employee

            </button>

        </form>

    </div>

</x-app-layout>
