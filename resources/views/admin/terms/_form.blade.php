@php($term = $term ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-input-label for="academic_session_id" value="Academic session" />
        <x-select id="academic_session_id" name="academic_session_id" class="mt-1 block w-full" required>
            <option value="">Select session…</option>
            @foreach ($sessions as $session)
                <option value="{{ $session->id }}" @selected((int) old('academic_session_id', $term?->academic_session_id) === $session->id)>{{ $session->name }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('academic_session_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="name" value="Term name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $term?->name)" required placeholder="e.g. First Term" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="sequence" value="Sequence" />
        <x-text-input id="sequence" type="number" min="1" max="10" name="sequence" class="mt-1 block w-full" :value="old('sequence', $term?->sequence ?? 1)" required />
        <x-input-error :messages="$errors->get('sequence')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="start_date" value="Start date" />
        <x-text-input id="start_date" type="date" name="start_date" class="mt-1 block w-full"
            :value="old('start_date', optional($term?->start_date)->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="end_date" value="End date" />
        <x-text-input id="end_date" type="date" name="end_date" class="mt-1 block w-full"
            :value="old('end_date', optional($term?->end_date)->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="is_current" value="0">
            <input type="checkbox" name="is_current" value="1" @checked(old('is_current', $term?->is_current))
                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
            <span class="text-sm text-gray-700">Set as the current term</span>
        </label>
    </div>
</div>
