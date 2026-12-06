<x-app-shell title="{{ $class->display_name }}">
    <x-page-header title="{{ $class->display_name }}" :subtitle="'Level '.($class->level ?: '—')">
        <x-slot name="actions">
            <a href="{{ route('admin.classes.edit', $class) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
        </x-slot>
    </x-page-header>

    <x-card title="Subjects & Teachers">
        @if ($class->classSubjects->isEmpty())
            <x-empty-state message="No subjects assigned to this class." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Subject</th>
                            <th class="py-2 pe-4">Teacher</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($class->classSubjects as $assignment)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $assignment->subject?->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $assignment->teacher?->name ?? 'Unassigned' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-app-shell>
