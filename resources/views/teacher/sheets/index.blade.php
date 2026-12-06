<x-app-shell title="Score Entry">
    <x-page-header title="Score Entry"
        :subtitle="$session ? $session->name.($term ? ' · '.$term->name : '') : 'No current session set.'" />

    @if (! $session || ! $term)
        <x-card>
            <x-empty-state message="An administrator must set a current session and term before scores can be entered." />
        </x-card>
    @elseif ($assignments->isEmpty())
        <x-card>
            <x-empty-state message="You have no class-subject assignments." />
        </x-card>
    @else
        <x-card title="My Assigned Subjects">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Class</th>
                            <th class="py-2 pe-4">Subject</th>
                            <th class="py-2 pe-4">Status</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($assignments as $assignment)
                            @php($sheet = $sheets->get($assignment->school_class_id.'-'.$assignment->subject_id))
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $assignment->schoolClass?->display_name }}</td>
                                <td class="py-3 pe-4 text-gray-700">{{ $assignment->subject?->name }}</td>
                                <td class="py-3 pe-4">
                                    @if ($sheet)
                                        <x-status-badge :status="$sheet->status" />
                                    @else
                                        <span class="text-xs text-gray-400">Not started</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    @if ($sheet)
                                        <a href="{{ route('teacher.sheets.show', $sheet) }}"
                                           class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-500">Open</a>
                                    @else
                                        <form method="POST" action="{{ route('teacher.sheets.open') }}">
                                            @csrf
                                            <input type="hidden" name="school_class_id" value="{{ $assignment->school_class_id }}">
                                            <input type="hidden" name="subject_id" value="{{ $assignment->subject_id }}">
                                            <input type="hidden" name="academic_session_id" value="{{ $session->id }}">
                                            <input type="hidden" name="term_id" value="{{ $term->id }}">
                                            <button type="submit" class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-500">Start</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</x-app-shell>
