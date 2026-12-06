<x-app-shell title="{{ $session->name }}">
    <x-page-header title="{{ $session->name }}"
        :subtitle="optional($session->start_date)->format('d M, Y').' — '.optional($session->end_date)->format('d M, Y')">
        <x-slot name="actions">
            @if ($session->is_current)
                <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">Current</span>
            @endif
            <a href="{{ route('admin.sessions.edit', $session) }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Edit</a>
        </x-slot>
    </x-page-header>

    <x-card title="Terms">
        @if ($session->terms->isEmpty())
            <x-empty-state message="No terms defined for this session." />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($session->terms as $term)
                    <li class="flex items-center justify-between py-3 text-sm">
                        <span class="font-medium text-gray-800">{{ $term->name }}</span>
                        <span class="text-gray-500">{{ optional($term->start_date)->format('d M, Y') }} — {{ optional($term->end_date)->format('d M, Y') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</x-app-shell>
