<x-app-shell title="New Student">
    <x-page-header title="New Student" />
    <x-card>
        <form method="POST" action="{{ route('admin.students.store') }}">
            @csrf
            @include('admin.students._form', ['student' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create Student</x-primary-button>
                <a href="{{ route('admin.students.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
