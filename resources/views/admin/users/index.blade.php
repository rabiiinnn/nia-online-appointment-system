<x-app-layout>

    <div class="p-6">

        <div class="flex justify-between items-center mb-4">

            <h1 class="text-2xl font-bold">
                Official Employees
            </h1>

            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.users.create') }}"
                   class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    Add Employee
                </a>
            @endif

        </div>

        <div class="mb-5 rounded border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">
            Super admin manages access and explicitly links each executive secretary to one or more officers. Department admins can view employees from their own department only.
        </div>

        <div class="space-y-6">
            @forelse($employeeGroups as $departmentName => $employees)
                <section class="overflow-hidden rounded-lg border bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b bg-gray-50 px-4 py-3">
                        <div>
                            <h2 class="font-semibold text-gray-900">{{ $departmentName }}</h2>
                            <p class="text-sm text-gray-500">{{ $employees->count() }} employee{{ $employees->count() === 1 ? '' : 's' }}</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px]">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                    <th class="border-b p-3">Name</th>
                                    <th class="border-b p-3">Email</th>
                                    <th class="border-b p-3">Position / Designation</th>
                                    <th class="border-b p-3">Access Level</th>
                                    <th class="border-b p-3">Status</th>
                                    @if(auth()->user()->isAdmin())
                                        <th class="border-b p-3">Actions</th>
                                    @endif
                                </tr>
                            </thead>

                            <tbody class="divide-y">
                                @foreach($employees as $user)
                                    <tr>
                                        <td class="p-3 font-medium text-gray-900">
                                            {{ $user->name }}
                                        </td>

                                        <td class="p-3 text-gray-700">
                                            {{ $user->email }}
                                            @if($user->phone)
                                                <div class="text-xs text-gray-400">{{ $user->phone }}</div>
                                            @endif
                                        </td>

                                        <td class="p-3 text-gray-700">
                                            {{ $user->designation ?: 'N/A' }}
                                        </td>

                                        <td class="p-3 text-gray-700">
                                            {{ $user->roles->pluck('name')->map(fn ($role) => match ($role) {
                                                'admin' => 'Super Admin',
                                                'department_admin' => 'Department Admin',
                                                'receptionist' => 'Reception Desk',
                                                'secretary' => 'Executive Secretary',
                                                default => 'Officer / Employee',
                                            })->join(', ') ?: 'Officer / Employee' }}
                                            @if($user->isSecretary())
                                                <div class="mt-1 text-xs text-gray-500">
                                                    Coordinates {{ $user->secretaryOfficers->pluck('name')->join(', ') ?: 'no officers yet' }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="p-3">
                                            <span @class([
                                                'rounded-full px-3 py-1 text-xs font-medium',
                                                'bg-green-100 text-green-700' => $user->is_active,
                                                'bg-gray-100 text-gray-600' => ! $user->is_active,
                                            ])>
                                                {{ $user->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>

                                        @if(auth()->user()->isAdmin())
                                            <td class="p-3">
                                                <div class="flex items-center gap-3">
                                                    @can('edit users')
                                                        <a href="{{ route('admin.users.edit', $user) }}" class="text-blue-600 hover:underline">
                                                            Edit
                                                        </a>
                                                    @endcan

                                                    @can('delete users')
                                                        @unless(auth()->user()->is($user))
                                                            <form method="POST"
                                                                  action="{{ route('admin.users.destroy', $user) }}"
                                                                  onsubmit="return confirm('Delete this employee? If they have appointment history, the account will be deactivated instead.');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="text-red-600 hover:underline">
                                                                    Delete
                                                                </button>
                                                            </form>
                                                        @endunless
                                                    @endcan
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @empty
                <div class="rounded-lg border bg-white p-8 text-center text-gray-500">
                    No employees found.
                </div>
            @endforelse
        </div>

    </div>

</x-app-layout>
