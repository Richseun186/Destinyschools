<x-app-shell title="Academic Sessions">
    <x-page-header title="Academic Sessions" subtitle="Define the school years results are recorded against.">
        <x-slot name="actions">
            <a href="{{ route('admin.sessions.create') }}"
               class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New Session</a>
        </x-slot>
    </x-page-header>

    <x-card>
        @if ($sessions->isEmpty())
            <x-empty-state message="No academic sessions created yet." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <th class="py-2 pe-4">Name</th>
                            <th class="py-2 pe-4">Start</th>
                            <th class="py-2 pe-4">End</th>
                            <th class="py-2 pe-4">Terms</th>
                            <th class="py-2 pe-4">Current</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($sessions as $session)
                            <tr>
                                <td class="py-3 pe-4 font-medium text-gray-800">{{ $session->name }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ optional($session->start_date)->format('d M, Y') }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ optional($session->end_date)->format('d M, Y') }}</td>
                                <td class="py-3 pe-4 text-gray-600">{{ $session->terms_count }}</td>
                                <td class="py-3 pe-4">
                                    @if ($session->is_current)
                                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">Current</span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.sessions.show', $session) }}" class="text-gray-600 hover:text-gray-800">View</a>
                                    <a href="{{ route('admin.sessions.edit', $session) }}" class="ms-3 text-indigo-600 hover:text-indigo-500">Edit</a>
                                    <form method="POST" action="{{ route('admin.sessions.destroy', $session) }}" class="ms-3 inline"
                                          onsubmit="return confirm('Delete this session?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-500">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $sessions->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
