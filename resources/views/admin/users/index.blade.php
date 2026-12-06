<x-app-shell title="Users">
    <x-page-header title="Users" subtitle="Manage administrators, teachers, students and parents.">
        <x-slot name="actions">
            <a href="{{ route('admin.users.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New User</a>
        </x-slot>
    </x-page-header>

    <x-card>
        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <div>
                <x-input-label for="search" value="Search" />
                <x-text-input id="search" name="search" class="mt-1" :value="request('search')" placeholder="Name or email" />
            </div>
            <div>
                <x-input-label for="role" value="Role" />
                <x-select id="role" name="role" class="mt-1">
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ ucfirst($role->name) }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-secondary-button>Filter</x-secondary-button>
        </form>

        @if ($users->isEmpty())
            <x-empty-state message="No users found." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Name</th>
                            <th class="py-2 pe-4">Email</th>
                            <th class="py-2 pe-4">Role</th>
                            <th class="py-2 pe-4">Status</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($users as $user)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $user->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $user->email }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ ucfirst($user->roles->pluck('name')->first() ?? '—') }}</td>
                                <td class="py-3 pe-4">
                                    @if ($user->is_active)
                                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.users.show', $user) }}" class="text-gray-600 hover:text-gray-800">View</a>
                                    <a href="{{ route('admin.users.edit', $user) }}" class="ms-3 text-indigo-600 hover:text-indigo-500">Edit</a>
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="ms-3 inline"
                                          onsubmit="return confirm('Delete this user?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $users->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
