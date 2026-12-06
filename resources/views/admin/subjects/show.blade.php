<x-app-shell title="{{ $subject->name }}">
    <x-page-header title="{{ $subject->name }}" :subtitle="'Code: '.$subject->code">
        <x-slot name="actions">
            <a href="{{ route('admin.subjects.edit', $subject) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
        </x-slot>
    </x-page-header>

    <x-card title="Classes Offering This Subject">
        @if ($subject->classSubjects->isEmpty())
            <x-empty-state message="This subject is not assigned to any class yet." />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($subject->classSubjects as $assignment)
                    <li class="flex items-center justify-between py-3 text-sm">
                        <span class="font-medium text-gray-800">{{ $assignment->schoolClass?->display_name }}</span>
                        <span class="text-gray-500">{{ $assignment->teacher?->name ?? 'Unassigned' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</x-app-shell>
