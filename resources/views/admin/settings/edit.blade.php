<x-app-shell title="School Settings">
    <x-page-header title="School Settings" subtitle="Details shown on report cards and printed documents." />

    <x-card>
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="name" value="School name" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $settings->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="motto" value="Motto" />
                    <x-text-input id="motto" name="motto" class="mt-1 block w-full" :value="old('motto', $settings->motto)" />
                    <x-input-error :messages="$errors->get('motto')" class="mt-2" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="address" value="Address" />
                    <x-text-input id="address" name="address" class="mt-1 block w-full" :value="old('address', $settings->address)" />
                    <x-input-error :messages="$errors->get('address')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="phone" value="Phone" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $settings->phone)" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="email" value="Email" />
                    <x-text-input id="email" type="email" name="email" class="mt-1 block w-full" :value="old('email', $settings->email)" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="principal_name" value="Principal name" />
                    <x-text-input id="principal_name" name="principal_name" class="mt-1 block w-full" :value="old('principal_name', $settings->principal_name)" />
                    <x-input-error :messages="$errors->get('principal_name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="logo" value="Logo" />
                    <input id="logo" type="file" name="logo" accept="image/*"
                           class="mt-1 block w-full text-sm text-gray-700 file:me-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100" />
                    <x-input-error :messages="$errors->get('logo')" class="mt-2" />
                    @if ($settings->logo_path)
                        <img src="{{ Illuminate\Support\Facades\Storage::url($settings->logo_path) }}" alt="Current logo" class="mt-3 h-16 rounded border border-gray-200 bg-white p-1">
                    @endif
                </div>
            </div>

            <div class="mt-6">
                <x-primary-button>Save Settings</x-primary-button>
            </div>
        </form>
    </x-card>
</x-app-shell>
