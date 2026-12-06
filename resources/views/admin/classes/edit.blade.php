<x-app-shell title="Edit Class">
    <x-page-header title="Edit Class" :subtitle="$class->display_name" />
    <x-card>
        <form method="POST" action="{{ route('admin.classes.update', $class) }}">
            @csrf @method('PUT')
            @include('admin.classes._form', ['class' => $class])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.classes.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
