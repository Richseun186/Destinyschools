<x-app-shell title="Classes">
    <x-page-header title="Classes" subtitle="Manage class levels and sections.">
        <x-slot name="actions">
            <a href="{{ route('admin.classes.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New Class</a>
        </x-slot>
    </x-page-header>

    <x-card>
        @if ($classes->isEmpty())
            <x-empty-state message="No classes created yet." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Name</th>
                            <th class="py-2 pe-4">Section</th>
                            <th class="py-2 pe-4">Level</th>
                            <th class="py-2 pe-4">Students</th>
                            <th class="py-2 pe-4">Subjects</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($classes as $class)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $class->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $class->section ?: '—' }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $class->level ?: '—' }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $class->students_count }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $class->class_subjects_count }}</td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.classes.show', $class) }}" class="text-gray-600 hover:text-gray-800">View</a>
                                    <a href="{{ route('admin.classes.edit', $class) }}" class="ms-3 text-indigo-600 hover:text-indigo-500">Edit</a>
                                    <form method="POST" action="{{ route('admin.classes.destroy', $class) }}" class="ms-3 inline"
                                          onsubmit="return confirm('Delete this class?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $classes->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
