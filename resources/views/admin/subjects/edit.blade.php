<x-app-shell title="Edit Subject">
    <x-page-header title="Edit Subject" :subtitle="$subject->name" />
    <x-card>
        <form method="POST" action="{{ route('admin.subjects.update', $subject) }}">
            @csrf @method('PUT')
            @include('admin.subjects._form', ['subject' => $subject])
            <div class="mt-6 flex gap-3">
                <x-primary-button>Save Changes</x-primary-button>
                <a href="{{ route('admin.subjects.index') }}" class="text-sm text-gray-600 hover:text-gray-800 self-center">Cancel</a>
            </div>
        </form>
    </x-card>
</x-app-shell>
