<x-app-shell title="Subject Assignments">
    <x-page-header title="Class-Subject Assignments" subtitle="Assign subjects to classes and the teacher responsible for each.">
        <x-slot name="actions">
            <a href="{{ route('admin.class-subjects.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New Assignment</a>
        </x-slot>
    </x-page-header>

    <x-card>
        <form method="GET" action="{{ route('admin.class-subjects.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <div>
                <x-input-label for="school_class_id" value="Filter by class" />
                <x-select id="school_class_id" name="school_class_id" class="mt-1" onchange="this.form.submit()">
                    <option value="">All classes</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((int) request('school_class_id') === $class->id)>{{ $class->display_name }}</option>
                    @endforeach
                </x-select>
            </div>
        </form>

        @if ($assignments->isEmpty())
            <x-empty-state message="No assignments found." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Class</th>
                            <th class="py-2 pe-4">Subject</th>
                            <th class="py-2 pe-4">Teacher</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($assignments as $assignment)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $assignment->schoolClass?->display_name }}</td>
                                <td class="py-3 pe-4 text-gray-700">{{ $assignment->subject?->name }}</td>
                                <td class="py-3 pe-4 text-gray-700">{{ $assignment->teacher?->name ?? 'Unassigned' }}</td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.class-subjects.show', $assignment) }}" class="text-gray-600 hover:text-gray-800">View</a>
                                    <a href="{{ route('admin.class-subjects.edit', $assignment) }}" class="ms-3 text-indigo-600 hover:text-indigo-500">Edit</a>
                                    <form method="POST" action="{{ route('admin.class-subjects.destroy', $assignment) }}" class="ms-3 inline"
                                          onsubmit="return confirm('Remove this assignment?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-500">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $assignments->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
