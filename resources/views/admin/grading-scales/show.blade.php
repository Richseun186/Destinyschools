<x-app-shell title="Grading Scale">
    <x-page-header title="Grading Scale" :subtitle="$scale->grade">
        <x-slot name="actions">
            <a href="{{ route('admin.grading-scales.edit', $scale) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
        </x-slot>
    </x-page-header>

    <x-card>
        <dl class="grid gap-4 sm:grid-cols-2 text-sm">
            <div><dt class="text-gray-500">Label</dt><dd class="mt-1 font-medium text-gray-800">{{ $scale->name ?: '—' }}</dd></div>
            <div><dt class="text-gray-500">Grade</dt><dd class="mt-1 font-medium text-gray-800">{{ $scale->grade }}</dd></div>
            <div><dt class="text-gray-500">Range</dt><dd class="mt-1 font-medium text-gray-800">{{ number_format((float) $scale->min_score, 2) }} – {{ number_format((float) $scale->max_score, 2) }}</dd></div>
            <div><dt class="text-gray-500">Grade point</dt><dd class="mt-1 font-medium text-gray-800">{{ $scale->grade_point !== null ? number_format((float) $scale->grade_point, 2) : '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-gray-500">Remark</dt><dd class="mt-1 font-medium text-gray-800">{{ $scale->remark }}</dd></div>
        </dl>
    </x-card>
</x-app-shell>
