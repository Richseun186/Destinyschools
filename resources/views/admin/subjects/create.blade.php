<x-app-shell title="New Subject">
    <x-page-header title="New Subject" />
    <x-card>
        <form method="POST" action="{{ route('admin.subjects.store') }}">
            @csrf
            @include('admin.subjects._form', ['subject' => null])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Create Subject</x-primary-button>
                <a href="{{ route('admin.subjects.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
