@php($session = $session ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-input-label for="name" value="Session name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $session?->name)" required placeholder="e.g. 2025/2026" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="start_date" value="Start date" />
        <x-text-input id="start_date" type="date" name="start_date" class="mt-1 block w-full"
            :value="old('start_date', optional($session?->start_date)->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="end_date" value="End date" />
        <x-text-input id="end_date" type="date" name="end_date" class="mt-1 block w-full"
            :value="old('end_date', optional($session?->end_date)->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="is_current" value="0">
            <input type="checkbox" name="is_current" value="1" @checked(old('is_current', $session?->is_current))
                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
            <span class="text-sm text-gray-700">Set as the current academic session</span>
        </label>
        <x-input-error :messages="$errors->get('is_current')" class="mt-2" />
    </div>
</div>
