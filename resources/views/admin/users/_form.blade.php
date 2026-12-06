@php($user = $user ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-input-label for="name" value="Full name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $user?->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" value="Email" />
        <x-text-input id="email" type="email" name="email" class="mt-1 block w-full" :value="old('email', $user?->email)" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="phone" value="Phone" />
        <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $user?->phone)" />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="role" value="Role" />
        <x-select id="role" name="role" class="mt-1 block w-full" required>
            <option value="">Select role…</option>
            @foreach ($roles as $role)
                <option value="{{ $role->name }}" @selected(old('role', $user?->roles->pluck('name')->first()) === $role->name)>{{ ucfirst($role->name) }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('role')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="password" value="Password {{ $user ? '(leave blank to keep current)' : '' }}" />
        <x-text-input id="password" type="password" name="password" class="mt-1 block w-full" autocomplete="new-password" />
        <x-input-error :messages="$errors->get('password')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="password_confirmation" value="Confirm password" />
        <x-text-input id="password_confirmation" type="password" name="password_confirmation" class="mt-1 block w-full" autocomplete="new-password" />
    </div>

    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user?->is_active ?? true))
                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
            <span class="text-sm text-gray-700">Account is active</span>
        </label>
    </div>
</div>
