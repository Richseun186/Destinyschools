<x-app-shell title="Results">
    <x-page-header title="Results" subtitle="View and download published term results." />

    @if ($students->isEmpty())
        <x-empty-state message="No student records available to display." />
    @else
        @if ($students->count() > 1)
            <x-card class="mb-6">
                <form method="GET" action="{{ route('results.index') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="student_id" value="Select student" />
                        <x-select id="student_id" name="student_id" class="mt-1" onchange="this.form.submit()">
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected($selected?->id === $student->id)>
                                    {{ $student->full_name }} — {{ $student->admission_number }}
                                </option>
                            @endforeach
                        </x-select>
                    </div>
                </form>
            </x-card>
        @endif

        <x-card :title="$selected ? 'Published results for '.$selected->full_name : 'Published results'">
            @if ($results->isEmpty())
                <x-empty-state message="No published results available yet." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <th class="py-2 pe-4">Session / Term</th>
                                <th class="py-2 pe-4">Average</th>
                                <th class="py-2 pe-4">Grade</th>
                                <th class="py-2 pe-4">Position</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($results as $result)
                                <tr>
                                    <td class="py-3 pe-4">
                                        <span class="font-medium text-gray-800">{{ $result->term?->academicSession?->name }}</span><br>
                                        <span class="text-xs text-gray-500">{{ $result->term?->name }}</span>
                                    </td>
                                    <td class="py-3 pe-4 text-gray-700">{{ number_format((float) $result->average, 2) }}%</td>
                                    <td class="py-3 pe-4"><x-status-badge :status="$result->grade ?? 'n/a'" /></td>
                                    <td class="py-3 pe-4 text-gray-700">
                                        {{ $result->class_position ?? '—' }}{{ $result->class_size ? ' / '.$result->class_size : '' }}
                                    </td>
                                    <td class="py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('results.show', $result) }}" class="text-indigo-600 hover:text-indigo-500">View</a>
                                        <a href="{{ route('results.report-card', $result) }}" class="ms-3 text-gray-600 hover:text-gray-800">PDF</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    @endif
</x-app-shell>
