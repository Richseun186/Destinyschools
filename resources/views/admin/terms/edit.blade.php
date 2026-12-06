<x-app-shell title="Edit Term">
    <x-page-header title="Edit Term" :subtitle="$term->name" />
    <x-card>
        <form method="POST" action="{{ route('admin.terms.update', $term) }}">
            @csrf @method('PUT')
            @include('admin.terms._form', ['term' => $term])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.terms.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
