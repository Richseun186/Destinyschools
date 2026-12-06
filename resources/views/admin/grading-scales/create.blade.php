<x-app-shell title="New Grading Scale">
    <x-page-header title="New Grading Scale" />
    <x-card>
        <form method="POST" action="{{ route('admin.grading-scales.store') }}">
            @csrf
            @include('admin.grading-scales._form', ['scale' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create Scale</x-primary-button>
                <a href="{{ route('admin.grading-scales.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
