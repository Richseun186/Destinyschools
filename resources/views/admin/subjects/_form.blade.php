@php($subject = $subject ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-input-label for="name" value="Subject name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $subject?->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="code" value="Subject code" />
        <x-text-input id="code" name="code" class="mt-1 block w-full" :value="old('code', $subject?->code)" required placeholder="e.g. MTH" />
        <x-input-error :messages="$errors->get('code')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="is_core" value="0">
            <input type="checkbox" name="is_core" value="1" @checked(old('is_core', $subject?->is_core))
                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
            <span class="text-sm text-gray-700">This is a core subject</span>
        </label>
    </div>
</div>
