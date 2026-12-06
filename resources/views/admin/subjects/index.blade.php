<x-app-shell title="Subjects">
    <x-page-header title="Subjects" subtitle="Define the subjects offered by the school.">
        <x-slot name="actions">
            <a href="{{ route('admin.subjects.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New Subject</a>
        </x-slot>
    </x-page-header>

    <x-card>
        @if ($subjects->isEmpty())
            <x-empty-state message="No subjects created yet." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Name</th>
                            <th class="py-2 pe-4">Code</th>
                            <th class="py-2 pe-4">Core</th>
                            <th class="py-2 pe-4">Classes</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($subjects as $subject)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $subject->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $subject->code }}</td>
                                <td class="py-3 pe-4">
                                    @if ($subject->is_core)
                                        <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-700">Core</span>
                                    @else
                                        <span class="text-xs text-gray-400">Elective</span>
                                    @endif
                                </td>
                                <td class="py-3 pe-4 text-gray-600">{{ $subject->class_subjects_count }}</td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.subjects.show', $subject) }}" class="text-gray-600 hover:text-gray-800">View</a>
                                    <a href="{{ route('admin.subjects.edit', $subject) }}" class="ms-3 text-indigo-600 hover:text-indigo-500">Edit</a>
                                    <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}" class="ms-3 inline"
                                          onsubmit="return confirm('Delete this subject?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $subjects->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
