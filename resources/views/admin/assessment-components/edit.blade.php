<x-app-shell title="Edit Component">
    <x-page-header title="Edit Assessment Component" :subtitle="$assessmentComponent->name" />
    <x-card>
        <form method="POST" action="{{ route('admin.assessment-components.update', $assessmentComponent) }}">
            @csrf @method('PUT')
            @include('admin.assessment-components._form', ['assessmentComponent' => $assessmentComponent])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.assessment-components.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
