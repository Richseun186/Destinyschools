<x-app-shell title="{{ $student->full_name }}">
    <x-page-header title="{{ $student->full_name }}"
        :subtitle="($student->schoolClass?->display_name ?? 'No class').' · '.$student->admission_number">
        <x-slot name="actions">
            <a href="{{ route('admin.students.edit', $student) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
            <form method="POST" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Archive this student?')">
                @csrf @method('DELETE')
                <x-danger-button>Archive</x-danger-button>
            </form>
        </x-slot>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="Profile">
            <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                <div><dt class="text-gray-500">Status</dt><dd class="mt-1"><x-status-badge :status="$student->status" /></dd></div>
                <div><dt class="text-gray-500">Gender</dt><dd class="mt-1 font-medium text-gray-800">{{ $student->gender ? ucfirst($student->gender) : '—' }}</dd></div>
                <div><dt class="text-gray-500">Date of birth</dt><dd class="mt-1 font-medium text-gray-800">{{ optional($student->date_of_birth)->format('d M, Y') ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Enrolled</dt><dd class="mt-1 font-medium text-gray-800">{{ optional($student->enrolled_at)->format('d M, Y') ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Guardian</dt><dd class="mt-1 font-medium text-gray-800">{{ $student->guardian_name ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Guardian phone</dt><dd class="mt-1 font-medium text-gray-800">{{ $student->guardian_phone ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-500">Address</dt><dd class="mt-1 font-medium text-gray-800">{{ $student->address ?: '—' }}</dd></div>
            </dl>
        </x-card>

        <x-card title="Published Term Results">
            @if ($student->termResults->isEmpty())
                <x-empty-state message="No results recorded." />
            @else
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($student->termResults as $result)
                        <li class="flex items-center justify-between py-3">
                            <span class="text-gray-700">{{ $result->term?->academicSession?->name }} · {{ $result->term?->name }}</span>
                            <span class="text-gray-500">{{ number_format((float) $result->average, 2) }}% · {{ $result->grade ?? '—' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>

    @if ($student->promotions->isNotEmpty())
        <div class="mt-6">
            <x-card title="Promotion History">
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($student->promotions as $promotion)
                        <li class="py-3 text-gray-700">
                            {{ optional($promotion->promoted_at)->format('d M, Y') }} —
                            {{ $promotion->remarks ?: 'Promoted' }}
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>
    @endif
</x-app-shell>
