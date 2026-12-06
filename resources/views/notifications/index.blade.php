<x-app-shell title="Notifications">
    <x-page-header title="Notifications">
        <x-slot name="actions">
            @if (auth()->user()->unreadNotifications->count() > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <x-secondary-button>Mark all as read</x-secondary-button>
                </form>
            @endif
        </x-slot>
    </x-page-header>

    <x-card>
        @if ($notifications->isEmpty())
            <x-empty-state message="You have no notifications." />
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($notifications as $notification)
                    @php($data = $notification->data)
                    <li class="flex items-start justify-between gap-4 py-4 {{ $notification->read_at ? '' : 'bg-indigo-50/40 -mx-6 px-6' }}">
                        <div>
                            <p class="text-sm font-medium text-gray-800">
                                {{ $data['title'] ?? 'Notification' }}
                            </p>
                            <p class="mt-0.5 text-sm text-gray-600">{{ $data['message'] ?? '' }}</p>
                            <p class="mt-1 text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>
                        @unless ($notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-indigo-600 hover:text-indigo-500">Mark read</button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $notifications->links() }}</div>
        @endif
    </x-card>
</x-app-shell>
