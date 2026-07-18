<x-app-layout>

    <div class="p-6">

        <div class="flex justify-between items-center mb-4">

            <h1 class="text-2xl font-bold">
                Official Users
            </h1>

            <a href="{{ route('admin.users.create') }}"
               class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                Add User
            </a>

        </div>

        <table class="w-full border">

            <thead>
                <tr>
                    <th class="border p-2">Name</th>
                    <th class="border p-2">Email</th>
                    <th class="border p-2">Role</th>
                    <th class="border p-2">Department</th>
                    <th class="border p-2">Designation</th>
                    <th class="border p-2">Status</th>
                </tr>
            </thead>

            <tbody>

            @foreach($users as $user)

                <tr>

                    <td class="border p-2">
                        {{ $user->name }}
                    </td>

                    <td class="border p-2">
                        {{ $user->email }}
                    </td>

                    <td class="border p-2">
                        {{ $user->roles->pluck('name')->map(fn ($role) => ucfirst($role))->join(', ') ?: 'N/A' }}
                    </td>

                    <td class="border p-2">
                        {{ $user->department?->name ?? 'N/A' }}
                    </td>

                    <td class="border p-2">
                        {{ $user->designation }}
                    </td>

                    <td class="border p-2">
                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                    </td>

                </tr>

            @endforeach

            </tbody>

        </table>

    </div>

</x-app-layout>
