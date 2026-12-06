<x-app-shell title="Edit Assignment">
    <x-page-header title="Edit Assignment"
        :subtitle="$assignment->schoolClass?->display_name.' · '.$assignment->subject?->name" />
    <x-card>
        <form method="POST" action="{{ route('admin.class-subjects.update', $assignment) }}">
            @csrf @method('PUT')
            @include('admin.class-subjects._form', ['assignment' => $assignment])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.class-subjects.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
