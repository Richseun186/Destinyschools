<x-app-shell title="My Dashboard">
    @if (! $student)
        <x-page-header title="My Dashboard" />
        <x-empty-state message="No student record is linked to your account. Please contact the school office." />
    @else
        <x-page-header title="Welcome, {{ $student->full_name }}"
            :subtitle="($student->schoolClass?->display_name ?? 'No class').' · Admission No: '.$student->admission_number" />

        @if ($annual && $annual['terms_count'] > 0)
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-stat label="Annual Average" :value="number_format($annual['average'], 2).'%'" tone="indigo" />
                <x-stat label="Overall Grade" :value="$annual['grade'] ?? '—'" tone="green" />
                <x-stat label="Grade Point" :value="$annual['grade_point'] !== null ? number_format($annual['grade_point'], 2) : '—'" tone="blue" />
                <x-stat label="Terms Recorded" :value="$annual['terms_count']" tone="amber" />
            </div>
        @endif

        <div class="mt-6">
            <x-card title="Published Term Results">
                @if ($results->isEmpty())
                    <x-empty-state message="No published results available yet." />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    <th class="py-2 pe-4">Session / Term</th>
                                    <th class="py-2 pe-4">Subjects</th>
                                    <th class="py-2 pe-4">Total</th>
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
                                        <td class="py-3 pe-4 text-gray-700">{{ $result->subjects_offered }}</td>
                                        <td class="py-3 pe-4 text-gray-700">{{ number_format((float) $result->total_score, 2) }}</td>
                                        <td class="py-3 pe-4 text-gray-700">{{ number_format((float) $result->average, 2) }}%</td>
                                        <td class="py-3 pe-4"><x-status-badge :status="$result->grade ?? 'n/a'" /></td>
                                        <td class="py-3 pe-4 text-gray-700">
                                            {{ $result->class_position ?? '—' }}{{ $result->class_size ? ' / '.$result->class_size : '' }}
                                        </td>
                                        <td class="py-3 text-right">
                                            <a href="{{ route('results.show', $result) }}"
                                               class="text-indigo-600 hover:text-indigo-500">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>
    @endif
</x-app-shell>
