<x-app-shell title="{{ $user->name }}">
    <x-page-header title="{{ $user->name }}" :subtitle="$user->email">
        <x-slot name="actions">
            <a href="{{ route('admin.users.edit', $user) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
        </x-slot>
    </x-page-header>

    <x-card>
        <dl class="grid gap-4 sm:grid-cols-2 text-sm">
            <div><dt class="text-gray-500">Role</dt><dd class="mt-1 font-medium text-gray-800">{{ ucfirst($user->roles->pluck('name')->first() ?? '—') }}</dd></div>
            <div><dt class="text-gray-500">Phone</dt><dd class="mt-1 font-medium text-gray-800">{{ $user->phone ?: '—' }}</dd></div>
            <div><dt class="text-gray-500">Status</dt><dd class="mt-1 font-medium text-gray-800">{{ $user->is_active ? 'Active' : 'Inactive' }}</dd></div>
            @if ($user->student)
                <div><dt class="text-gray-500">Linked student</dt><dd class="mt-1 font-medium text-gray-800">{{ $user->student->full_name }} ({{ $user->student->schoolClass?->display_name }})</dd></div>
            @endif
        </dl>
    </x-card>
</x-app-shell>
