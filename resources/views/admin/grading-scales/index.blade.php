<x-app-shell title="Grading Scales">
    <x-page-header title="Grading Scales" subtitle="Map score ranges to grades, remarks and grade points.">
        <x-slot name="actions">
            <a href="{{ route('admin.grading-scales.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New Scale</a>
        </x-slot>
    </x-page-header>

    <x-card>
        @if ($scales->isEmpty())
            <x-empty-state message="No grading scales defined yet." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Label</th>
                            <th class="py-2 pe-4">Range</th>
                            <th class="py-2 pe-4">Grade</th>
                            <th class="py-2 pe-4">Grade Point</th>
                            <th class="py-2 pe-4">Remark</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($scales as $scale)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $scale->name ?: '—' }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ number_format((float) $scale->min_score, 2) }} – {{ number_format((float) $scale->max_score, 2) }}</td>
                                <td class="py-3 pe-4"><x-status-badge :status="$scale->grade" /></td>
                                <td class="py-3 pe-4 text-gray-600">{{ $scale->grade_point !== null ? number_format((float) $scale->grade_point, 2) : '—' }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $scale->remark }}</td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.grading-scales.edit', $scale) }}" class="text-indigo-600 hover:text-indigo-500">Edit</a>
                                    <form method="POST" action="{{ route('admin.grading-scales.destroy', $scale) }}" class="ms-3 inline"
                                          onsubmit="return confirm('Delete this grading scale?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $scales->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
