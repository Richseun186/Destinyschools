<x-app-shell title="Assessment Components">
    <x-page-header title="Assessment Components" subtitle="Configure score components such as CA1, CA2 and Exam.">
        <x-slot name="actions">
            <a href="{{ route('admin.assessment-components.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New Component</a>
        </x-slot>
    </x-page-header>

    <x-card>
        @if ($components->isEmpty())
            <x-empty-state message="No assessment components configured yet." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Name</th>
                            <th class="py-2 pe-4">Max Score</th>
                            <th class="py-2 pe-4">Exam</th>
                            <th class="py-2 pe-4">Order</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($components as $assessmentComponent)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $assessmentComponent->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ rtrim(rtrim(number_format((float) $assessmentComponent->max_score, 2), '0'), '.') }}</td>
                                <td class="py-3 pe-4">
                                    @if ($assessmentComponent->is_exam)
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Exam</span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 pe-4 text-gray-600">{{ $assessmentComponent->sort_order }}</td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.assessment-components.edit', $assessmentComponent) }}" class="text-indigo-600 hover:text-indigo-500">Edit</a>
                                    <form method="POST" action="{{ route('admin.assessment-components.destroy', $assessmentComponent) }}" class="ms-3 inline"
                                          onsubmit="return confirm('Delete this component?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $components->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
