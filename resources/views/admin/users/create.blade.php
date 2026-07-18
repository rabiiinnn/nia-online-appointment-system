<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Add Official User</h2>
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

                <input type="password"
                       name="password"
                       class="w-full border rounded p-2"
                       required>
                @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Role</label>

                <select name="role"
                        class="w-full border rounded p-2"
                        required>
                    <option value="">Select Role</option>
                    <option value="staff" @selected(old('role') === 'staff')>Officer / Staff</option>
                    <option value="receptionist" @selected(old('role') === 'receptionist')>Receptionist</option>
                    <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                </select>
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
                <p class="text-sm text-gray-500 mt-1">Required for officers and receptionists.</p>
                @error('department_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label>Designation</label>

                <input type="text"
                       name="designation"
                       value="{{ old('designation') }}"
                       class="w-full border rounded p-2"
                       placeholder="Section Officer"
                       required>
                @error('designation') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="bg-blue-600 text-white px-4 py-2 rounded">

                Save User

            </button>

        </form>

    </div>

</x-app-layout>
