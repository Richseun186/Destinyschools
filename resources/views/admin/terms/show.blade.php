<x-app-shell title="{{ $term->name }}">
    <x-page-header title="{{ $term->name }}" :subtitle="$term->academicSession?->name">
        <x-slot name="actions">
            <a href="{{ route('admin.terms.edit', $term) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
        </x-slot>
    </x-page-header>

    <x-card title="Result Sheets">
        @if ($term->resultSheets->isEmpty())
            <x-empty-state message="No result sheets for this term yet." />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($term->resultSheets as $sheet)
                    <li class="flex items-center justify-between py-3 text-sm">
                        <span class="text-gray-700">Sheet #{{ $sheet->id }}</span>
                        <x-status-badge :status="$sheet->status" />
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</x-app-shell>
