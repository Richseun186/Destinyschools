<x-app-shell title="Edit User">
    <x-page-header title="Edit User" :subtitle="$user->name" />
    <x-card>
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf @method('PUT')
            @include('admin.users._form', ['user' => $user])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
