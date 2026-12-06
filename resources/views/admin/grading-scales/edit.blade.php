<x-app-shell title="Edit Grading Scale">
    <x-page-header title="Edit Grading Scale" :subtitle="$scale->grade" />
    <x-card>
        <form method="POST" action="{{ route('admin.grading-scales.update', $scale) }}">
            @csrf @method('PUT')
            @include('admin.grading-scales._form', ['scale' => $scale])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.grading-scales.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
