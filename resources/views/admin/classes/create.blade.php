<x-app-shell title="New Class">
    <x-page-header title="New Class" />
    <x-card>
        <form method="POST" action="{{ route('admin.classes.store') }}">
            @csrf
            @include('admin.classes._form', ['class' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create Class</x-primary-button>
                <a href="{{ route('admin.classes.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
