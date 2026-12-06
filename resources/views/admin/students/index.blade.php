<x-app-shell title="Students">
    <x-page-header title="Students" subtitle="Manage student records, import and promotion.">
        <x-slot name="actions">
            <a href="{{ route('admin.students.export') }}"
               class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">Export</a>
            <a href="{{ route('admin.students.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New Student</a>
        </x-slot>
    </x-page-header>

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <x-card title="Import Students (CSV / Excel)">
            <form method="POST" action="{{ route('admin.students.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <x-input-label for="file" value="Spreadsheet" />
                    <input id="file" type="file" name="file" accept=".csv,.txt,.xlsx,.xls" required
                           class="mt-1 block w-full text-sm text-gray-700 file:me-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100" />
                    <x-input-error :messages="$errors->get('file')" class="mt-2" />
                </div>
                <x-primary-button>Import</x-primary-button>
            </form>
        </x-card>

        <x-card title="Filter">
            <form method="GET" action="{{ route('admin.students.index') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <x-input-label for="search" value="Search" />
                    <x-text-input id="search" name="search" class="mt-1" :value="request('search')" placeholder="Name or admission no." />
                </div>
                <div>
                    <x-input-label for="filter_class" value="Class" />
                    <x-select id="filter_class" name="school_class_id" class="mt-1">
                        <option value="">All classes</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((int) request('school_class_id') === $class->id)>{{ $class->display_name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div>
                    <x-input-label for="filter_status" value="Status" />
                    <x-select id="filter_status" name="status" class="mt-1">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </x-select>
                </div>
                <x-secondary-button>Apply</x-secondary-button>
            </form>
        </x-card>
    </div>

    <form method="POST" action="{{ route('admin.students.promote') }}">
        @csrf
        <x-card title="Students">
            <x-slot name="actions">
                <x-select name="to_class_id" class="text-xs" required>
                    <option value="">Promote selected to…</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->display_name }}</option>
                    @endforeach
                </x-select>
                <x-secondary-button>Promote Selected</x-secondary-button>
            </x-slot>

            @if ($students->isEmpty())
                <x-empty-state message="No students found." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <th class="py-2 pe-3"></th>
                                <th class="py-2 pe-4">Admission No.</th>
                                <th class="py-2 pe-4">Name</th>
                                <th class="py-2 pe-4">Class</th>
                                <th class="py-2 pe-4">Status</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($students as $student)
                                <tr>
                                    <td class="py-3 pe-3">
                                        <input type="checkbox" name="student_ids[]" value="{{ $student->id }}"
                                               class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    </td>
                                    <td class="py-3 pe-4 text-gray-600">{{ $student->admission_number }}</td>
                                    <td class="py-3 pe-4 font-medium text-gray-800">{{ $student->full_name }}</td>
                                    <td class="py-3 pe-4 text-gray-600">{{ $student->schoolClass?->display_name ?? '—' }}</td>
                                    <td class="py-3 pe-4"><x-status-badge :status="$student->status" /></td>
                                    <td class="py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.students.show', $student) }}" class="text-gray-600 hover:text-gray-800">View</a>
                                        <a href="{{ route('admin.students.edit', $student) }}" class="ms-3 text-indigo-600 hover:text-indigo-500">Edit</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $students->links() }}</div>
            @endif
        </x-card>
    </form>
</x-app-shell>
