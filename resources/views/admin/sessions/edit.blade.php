<x-app-shell title="Edit Session">
    <x-page-header title="Edit Academic Session" :subtitle="$session->name" />
    <x-card>
        <form method="POST" action="{{ route('admin.sessions.update', $session) }}">
            @csrf @method('PUT')
            @include('admin.sessions._form', ['session' => $session])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.sessions.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
