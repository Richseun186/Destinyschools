<x-app-shell title="New Session">
    <x-page-header title="New Academic Session" />
    <x-card>
        <form method="POST" action="{{ route('admin.sessions.store') }}">
            @csrf
            @include('admin.sessions._form', ['session' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create Session</x-primary-button>
                <a href="{{ route('admin.sessions.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
