<x-app-layout>

    <div class="max-w-2xl mx-auto p-6">

        <h2 class="text-xl font-bold mb-6">
            Add Officer
        </h2>

        <form method="POST"
              action="{{ route('admin.users.store') }}">

            @csrf

            <div class="mb-4">
                <label>Name</label>

                <input type="text"
                       name="name"
                       class="w-full border rounded p-2"
                       required>
            </div>

            <div class="mb-4">
                <label>Email</label>

                <input type="email"
                       name="email"
                       class="w-full border rounded p-2"
                       required>
            </div>

            <div class="mb-4">
                <label>Password</label>

                <input type="password"
                       name="password"
                       class="w-full border rounded p-2"
                       required>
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

                        <option value="{{ $department->id }}">
                            {{ $department->name }}
                        </option>

                    @endforeach

                </select>
            </div>

            <div class="mb-4">
                <label>Designation</label>

                <input type="text"
                       name="designation"
                       class="w-full border rounded p-2"
                       placeholder="IT Officer"
                       required>
            </div>

            <button type="submit"
                    class="bg-blue-600 text-white px-4 py-2 rounded">

                Save Officer

            </button>

        </form>

    </div>

</x-app-layout>