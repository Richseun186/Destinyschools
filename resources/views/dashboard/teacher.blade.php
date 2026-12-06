<x-app-shell title="Teacher Dashboard">
    <x-page-header title="Teacher Dashboard"
        :subtitle="$session ? 'Current session: '.$session->name.($term ? ' · '.$term->name : '') : 'No current session set.'" />

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Assigned Classes/Subjects" :value="$assignments->count()" tone="indigo" />
        <x-stat label="Pending Entries" :value="$pending" tone="amber" />
        <x-stat label="Sheets Started" :value="$sheets->count()" tone="blue" />
    </div>

    <div class="mt-6">
        <x-card title="My Assignments">
            @if ($assignments->isEmpty())
                <x-empty-state message="You have no class-subject assignments yet." />
            @else
                <div class="space-y-2">
                    @foreach ($assignments as $assignment)
                        @php($sheet = $sheets->get($assignment->school_class_id.'-'.$assignment->subject_id))
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-gray-100 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-gray-800">
                                    {{ $assignment->schoolClass?->display_name }} · {{ $assignment->subject?->name }}
                                </p>
                                @if ($sheet)
                                    <div class="mt-1"><x-status-badge :status="$sheet->status" /></div>
                                @else
                                    <p class="mt-1 text-xs text-gray-400">Not started</p>
                                @endif
                            </div>
                            <a href="{{ route('teacher.sheets.index') }}"
                               class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-500">Open</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
</x-app-shell>
