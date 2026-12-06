<x-app-shell title="New Component">
    <x-page-header title="New Assessment Component" />
    <x-card>
        <form method="POST" action="{{ route('admin.assessment-components.store') }}">
            @csrf
            @include('admin.assessment-components._form', ['assessmentComponent' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create Component</x-primary-button>
                <a href="{{ route('admin.assessment-components.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
