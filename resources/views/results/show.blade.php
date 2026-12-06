<x-app-shell title="Result Details">
    <x-page-header title="{{ $result->student?->full_name }}"
        :subtitle="$result->term?->academicSession?->name.' · '.$result->term?->name">
        <x-slot name="actions">
            <a href="{{ route('results.report-card', $result) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Download Report Card</a>
            <a href="{{ route('results.index', ['student_id' => $result->student_id]) }}"
               class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">Back</a>
        </x-slot>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Class" :value="$result->schoolClass?->display_name ?? '—'" tone="blue" />
        <x-stat label="Average" :value="number_format((float) $result->average, 2).'%'" tone="indigo" />
        <x-stat label="Grade" :value="$result->grade ?? '—'" tone="green" />
        <x-stat label="Position" :value="($result->class_position ?? '—').($result->class_size ? ' / '.$result->class_size : '')" tone="amber" />
    </div>

    <div class="mt-6">
        <x-card title="Subject Breakdown">
            @if ($subjectResults->isEmpty())
                <x-empty-state message="No subject results recorded." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <th class="py-2 pe-4">Subject</th>
                                <th class="py-2 pe-4">Score</th>
                                <th class="py-2 pe-4">Obtainable</th>
                                <th class="py-2 pe-4">Grade</th>
                                <th class="py-2 pe-4">Remark</th>
                                <th class="py-2 pe-4">Position</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($subjectResults as $row)
                                <tr>
                                    <td class="py-3 pe-4 font-medium text-gray-800">{{ $row->subject?->name }}</td>
                                    <td class="py-3 pe-4 text-gray-700">{{ number_format((float) $row->total_score, 2) }}</td>
                                    <td class="py-3 pe-4 text-gray-700">{{ number_format((float) $row->obtainable, 2) }}</td>
                                    <td class="py-3 pe-4">{{ $row->grade ?? '—' }}</td>
                                    <td class="py-3 pe-4 text-gray-600">{{ $row->remark ?? '—' }}</td>
                                    <td class="py-3 pe-4 text-gray-700">{{ $row->subject_position ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-gray-200 font-semibold text-gray-800">
                                <td class="py-3 pe-4">Total</td>
                                <td class="py-3 pe-4">{{ number_format((float) $result->total_score, 2) }}</td>
                                <td class="py-3 pe-4">{{ number_format((float) $result->total_obtainable, 2) }}</td>
                                <td class="py-3 pe-4">{{ $result->grade ?? '—' }}</td>
                                <td class="py-3 pe-4" colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-card>
    </div>

    @if ($result->teacher_comment || $result->principal_comment)
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            @if ($result->teacher_comment)
                <x-card title="Teacher Comment"><p class="text-sm text-gray-700">{{ $result->teacher_comment }}</p></x-card>
            @endif
            @if ($result->principal_comment)
                <x-card title="Principal Comment"><p class="text-sm text-gray-700">{{ $result->principal_comment }}</p></x-card>
            @endif
        </div>
    @endif
</x-app-shell>
