<x-app-shell title="Edit Student">
    <x-page-header title="Edit Student" :subtitle="$student->full_name" />
    <x-card>
        <form method="POST" action="{{ route('admin.students.update', $student) }}">
            @csrf @method('PUT')
            @include('admin.students._form', ['student' => $student])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.students.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
