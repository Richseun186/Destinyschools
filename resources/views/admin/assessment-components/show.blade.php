<x-app-shell title="Assessment Component">
    <x-page-header title="{{ $assessmentComponent->name }}">
        <x-slot name="actions">
            <a href="{{ route('admin.assessment-components.edit', $assessmentComponent) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
        </x-slot>
    </x-page-header>

    <x-card>
        <dl class="grid gap-4 sm:grid-cols-2 text-sm">
            <div><dt class="text-gray-500">Name</dt><dd class="mt-1 font-medium text-gray-800">{{ $assessmentComponent->name }}</dd></div>
            <div><dt class="text-gray-500">Maximum score</dt><dd class="mt-1 font-medium text-gray-800">{{ rtrim(rtrim(number_format((float) $assessmentComponent->max_score, 2), '0'), '.') }}</dd></div>
            <div><dt class="text-gray-500">Sort order</dt><dd class="mt-1 font-medium text-gray-800">{{ $assessmentComponent->sort_order }}</dd></div>
            <div><dt class="text-gray-500">Exam component</dt><dd class="mt-1 font-medium text-gray-800">{{ $assessmentComponent->is_exam ? 'Yes' : 'No' }}</dd></div>
        </dl>
    </x-card>
</x-app-shell>
