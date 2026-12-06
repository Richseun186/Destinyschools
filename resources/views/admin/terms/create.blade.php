<x-app-shell title="New Term">
    <x-page-header title="New Term" />
    <x-card>
        <form method="POST" action="{{ route('admin.terms.store') }}">
            @csrf
            @include('admin.terms._form', ['term' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create Term</x-primary-button>
                <a href="{{ route('admin.terms.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
