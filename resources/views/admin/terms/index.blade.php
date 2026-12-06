<x-app-shell title="Terms">
    <x-page-header title="Terms" subtitle="Break each academic session into terms.">
        <x-slot name="actions">
            <a href="{{ route('admin.terms.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New Term</a>
        </x-slot>
    </x-page-header>

    <x-card>
        @if ($terms->isEmpty())
            <x-empty-state message="No terms created yet." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Session</th>
                            <th class="py-2 pe-4">Term</th>
                            <th class="py-2 pe-4">Sequence</th>
                            <th class="py-2 pe-4">Dates</th>
                            <th class="py-2 pe-4">Current</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($terms as $term)
                            <tr>
                                <td class="py-3 pe-4 text-gray-700">{{ $term->academicSession?->name }}</td>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $term->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $term->sequence }}</td>
                                <td class="py-3 pe-4 text-gray-600">
                                    {{ optional($term->start_date)->format('d M, Y') }} — {{ optional($term->end_date)->format('d M, Y') }}
                                </td>
                                <td class="py-3 pe-4">
                                    @if ($term->is_current)
                                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">Current</span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.terms.show', $term) }}" class="text-gray-600 hover:text-gray-800">View</a>
                                    <a href="{{ route('admin.terms.edit', $term) }}" class="ms-3 text-indigo-600 hover:text-indigo-500">Edit</a>
                                    <form method="POST" action="{{ route('admin.terms.destroy', $term) }}" class="ms-3 inline"
                                          onsubmit="return confirm('Delete this term?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $terms->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
