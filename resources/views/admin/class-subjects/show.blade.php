<x-app-shell title="Assignment">
    <x-page-header title="{{ $assignment->schoolClass?->display_name }} · {{ $assignment->subject?->name }}">
        <x-slot name="actions">
            <a href="{{ route('admin.class-subjects.edit', $assignment) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
        </x-slot>
    </x-page-header>

    <x-card title="Details">
        <dl class="grid gap-4 sm:grid-cols-2 text-sm">
            <div>
                <dt class="text-gray-500">Class</dt>
                <dd class="mt-1 font-medium text-gray-800">{{ $assignment->schoolClass?->display_name }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Subject</dt>
                <dd class="mt-1 font-medium text-gray-800">{{ $assignment->subject?->name }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Teacher</dt>
                <dd class="mt-1 font-medium text-gray-800">{{ $assignment->teacher?->name ?? 'Unassigned' }}</dd>
            </div>
        </dl>
    </x-card>
</x-app-shell>
