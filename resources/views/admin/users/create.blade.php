<x-app-shell title="New User">
    <x-page-header title="New User" />
    <x-card>
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            @include('admin.users._form', ['user' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create User</x-primary-button>
                <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
