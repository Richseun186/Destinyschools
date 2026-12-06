@php($assessmentComponent = $assessmentComponent ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-input-label for="name" value="Component name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $assessmentComponent?->name)" required placeholder="e.g. CA1" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="max_score" value="Maximum score" />
        <x-text-input id="max_score" type="number" step="0.01" min="1" max="100" name="max_score" class="mt-1 block w-full" :value="old('max_score', $assessmentComponent?->max_score)" required />
        <x-input-error :messages="$errors->get('max_score')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="sort_order" value="Sort order" />
        <x-text-input id="sort_order" type="number" min="0" max="99" name="sort_order" class="mt-1 block w-full" :value="old('sort_order', $assessmentComponent?->sort_order ?? 0)" />
        <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
    </div>

    <div class="flex items-end">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="is_exam" value="0">
            <input type="checkbox" name="is_exam" value="1" @checked(old('is_exam', $assessmentComponent?->is_exam))
                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
            <span class="text-sm text-gray-700">This is the exam component</span>
        </label>
    </div>
</div>
