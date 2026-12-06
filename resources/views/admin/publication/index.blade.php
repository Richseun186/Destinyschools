<x-app-shell title="Publication">
    <x-page-header title="Result Publication" subtitle="Approve, publish and unlock result sheets." />

    @php($sessions = $terms->map(fn ($term) => $term->academicSession)->filter()->unique('id')->values())

    <div class="mb-6">
        <x-card title="Publish an Entire Term">
            <form method="POST" action="{{ route('admin.publication.publishTerm') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <x-input-label for="term_class" value="Class" />
                    <x-select id="term_class" name="school_class_id" class="mt-1" required>
                        <option value="">Select class…</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->display_name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div>
                    <x-input-label for="term_session" value="Session" />
                    <x-select id="term_session" name="academic_session_id" class="mt-1" required>
                        <option value="">Select session…</option>
                        @foreach ($sessions as $session)
                            <option value="{{ $session->id }}">{{ $session->name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div>
                    <x-input-label for="term_term" value="Term" />
                    <x-select id="term_term" name="term_id" class="mt-1" required>
                        <option value="">Select term…</option>
                        @foreach ($terms as $term)
                            <option value="{{ $term->id }}" data-session="{{ $term->academic_session_id }}">{{ $term->academicSession?->name }} · {{ $term->name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <x-primary-button>Publish Term</x-primary-button>
            </form>
        </x-card>
    </div>

    <x-card title="Result Sheets">
        <form method="GET" action="{{ route('admin.publication.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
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
            <x-secondary-button>Filter</x-secondary-button>
        </form>

        @if ($sheets->isEmpty())
            <x-empty-state message="No result sheets found." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Class</th>
                            <th class="py-2 pe-4">Subject</th>
                            <th class="py-2 pe-4">Term</th>
                            <th class="py-2 pe-4">Teacher</th>
                            <th class="py-2 pe-4">Status</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($sheets as $sheet)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $sheet->schoolClass?->display_name }}</td>
                                <td class="py-3 pe-4 text-gray-700">{{ $sheet->subject?->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $sheet->term?->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $sheet->teacher?->name ?? '—' }}</td>
                                <td class="py-3 pe-4"><x-status-badge :status="$sheet->status" /></td>
                                <td class="py-3 text-right">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        @if ($sheet->status === \App\Models\ResultSheet::STATUS_SUBMITTED)
                                            <form method="POST" action="{{ route('admin.publication.approve', $sheet) }}">
                                                @csrf
                                                <button type="submit" class="rounded-md bg-amber-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-amber-400">Approve</button>
                                            </form>
                                        @endif
                                        @if ($sheet->status === \App\Models\ResultSheet::STATUS_APPROVED)
                                            <form method="POST" action="{{ route('admin.publication.publish', $sheet) }}">
                                                @csrf
                                                <button type="submit" class="rounded-md bg-green-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-500">Publish</button>
                                            </form>
                                        @endif
                                        @if ($sheet->isLocked())
                                            <details class="relative">
                                                <summary class="cursor-pointer rounded-md bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-200">Unlock</summary>
                                                <form method="POST" action="{{ route('admin.publication.unlock', $sheet) }}"
                                                      class="absolute right-0 z-10 mt-2 w-64 rounded-md border border-gray-200 bg-white p-3 shadow-lg">
                                                    @csrf
                                                    <x-input-label for="reason{{ $sheet->id }}" value="Reason (min 5 chars)" />
                                                    <x-text-input id="reason{{ $sheet->id }}" name="reason" class="mt-1 block w-full" required minlength="5" />
                                                    <button type="submit" class="mt-2 w-full rounded-md bg-gray-800 px-3 py-1.5 text-xs font-medium text-white hover:bg-gray-700">Confirm Unlock</button>
                                                </form>
                                            </details>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $sheets->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
