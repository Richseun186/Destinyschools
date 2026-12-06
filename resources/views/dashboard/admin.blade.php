<x-app-shell title="Admin Dashboard">
    <x-page-header title="Admin Dashboard"
        :subtitle="$session ? 'Current session: '.$session->name.($term ? ' · '.$term->name : '') : 'No current session set.'" />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Active Students" :value="number_format($stats['students'])" tone="indigo" />
        <x-stat label="Classes" :value="number_format($stats['classes'])" tone="blue" />
        <x-stat label="Subjects" :value="number_format($stats['subjects'])" tone="green" />
        <x-stat label="Teachers" :value="number_format($stats['teachers'])" tone="amber" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-card title="Result Sheets by Status">
            @php
                $statuses = [
                    'draft' => 'Draft',
                    'submitted' => 'Submitted',
                    'approved' => 'Approved',
                    'published' => 'Published',
                ];
            @endphp
            @if ($sheetsByStatus->isEmpty())
                <x-empty-state message="No result sheets recorded for the current session." />
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($statuses as $key => $label)
                        <li class="flex items-center justify-between py-3">
                            <x-status-badge :status="$key" />
                            <span class="text-sm font-semibold text-gray-800">{{ $sheetsByStatus[$key] ?? 0 }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card title="Recent Activity">
            @if ($recentActivity->isEmpty())
                <x-empty-state message="No activity recorded yet." />
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($recentActivity as $activity)
                        <li class="py-3 text-sm">
                            <p class="text-gray-800">{{ $activity->description }}</p>
                            <p class="mt-0.5 text-xs text-gray-400">
                                {{ $activity->causer?->name ?? 'System' }} ·
                                {{ optional($activity->created_at)->diffForHumans() }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('admin.publication.index') }}"
           class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Manage Publication</a>
        <a href="{{ route('admin.students.index') }}"
           class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">Students</a>
        <a href="{{ route('admin.settings.edit') }}"
           class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">School Settings</a>
    </div>
</x-app-shell>
