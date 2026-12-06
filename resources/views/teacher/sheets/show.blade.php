<x-app-shell title="Enter Scores">
    @php
        $locked = $resultSheet->isLocked();
        $obtainable = $components->sum(fn ($c) => (float) $c->max_score);
    @endphp

    <x-page-header title="{{ $resultSheet->schoolClass?->display_name }} · {{ $resultSheet->subject?->name }}"
        :subtitle="$resultSheet->academicSession?->name.' · '.$resultSheet->term?->name">
        <x-slot name="actions">
            <x-status-badge :status="$resultSheet->status" />
            <a href="{{ route('teacher.sheets.index') }}"
               class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">Back</a>
        </x-slot>
    </x-page-header>

    @if ($locked)
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            This result sheet has been published and is locked. Contact an administrator to unlock it before making changes.
        </div>
    @endif

    @if ($students->isEmpty())
        <x-card><x-empty-state message="No active students in this class." /></x-card>
    @else
        <form method="POST" action="{{ route('teacher.sheets.store', $resultSheet) }}">
            @csrf
            <x-card title="Score Grid">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <th class="py-2 pe-4">Student</th>
                                @foreach ($components as $assessmentComponent)
                                    <th class="py-2 pe-2 text-center">
                                        {{ $assessmentComponent->name }}
                                        <div class="text-[10px] font-normal normal-case text-gray-400">max {{ rtrim(rtrim(number_format((float) $assessmentComponent->max_score, 2), '0'), '.') }}</div>
                                    </th>
                                @endforeach
                                <th class="py-2 pe-2 text-center text-gray-700">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($students as $student)
                                @php
                                    $studentScores = $scores->get($student->id) ?? collect();
                                    $initialTotal = $studentScores->sum(fn ($v) => (float) $v);
                                @endphp
                                <tr x-data="{ rowTotal: {{ (float) $initialTotal }} }">
                                    <td class="py-2 pe-4">
                                        <span class="font-medium text-gray-800">{{ $student->full_name }}</span><br>
                                        <span class="text-xs text-gray-400">{{ $student->admission_number }}</span>
                                    </td>
                                    @foreach ($components as $assessmentComponent)
                                        @php($name = 'grid['.$student->id.']['.$assessmentComponent->id.']')
                                        <td class="py-2 pe-2">
                                            <input type="number" step="0.01" min="0" max="{{ (float) $assessmentComponent->max_score }}"
                                                   name="{{ $name }}"
                                                   @disabled($locked)
                                                   value="{{ old('grid.'.$student->id.'.'.$assessmentComponent->id, $studentScores->get($assessmentComponent->id)) }}"
                                                   @input="rowTotal = Array.from($el.closest('tr').querySelectorAll('input[type=number]')).reduce((s, i) => s + (parseFloat(i.value) || 0), 0)"
                                                   class="w-20 rounded-md border-gray-300 text-center text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100" />
                                        </td>
                                    @endforeach
                                    <td class="py-2 pe-2 text-center font-medium text-gray-700">
                                        <span x-text="rowTotal.toFixed(2)">0.00</span>
                                        <span class="text-xs text-gray-400">/ {{ rtrim(rtrim(number_format($obtainable, 2), '0'), '.') }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @unless ($locked)
                    <div class="mt-5 flex items-center gap-3">
                        <x-primary-button>Save Scores</x-primary-button>
                        <span class="text-xs text-gray-400">Scores are saved as a draft until submitted.</span>
                    </div>
                @endunless
            </x-card>
        </form>

        @unless ($locked)
            <div class="mt-4">
                <form method="POST" action="{{ route('teacher.sheets.submit', $resultSheet) }}">
                    @csrf
                    <x-secondary-button>Submit for Approval</x-secondary-button>
                </form>
            </div>
        @endunless
    @endif
</x-app-shell>
