<x-app-shell title="New Assignment">
    <x-page-header title="New Class-Subject Assignment" />
    <x-card>
        <form method="POST" action="{{ route('admin.class-subjects.store') }}">
            @csrf
            @include('admin.class-subjects._form', ['assignment' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create Assignment</x-primary-button>
                <a href="{{ route('admin.class-subjects.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
