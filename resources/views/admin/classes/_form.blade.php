@php($class = $class ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-input-label for="name" value="Class name" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $class?->name)" required placeholder="e.g. SS 2" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="section" value="Section" />
        <x-text-input id="section" name="section" class="mt-1 block w-full" :value="old('section', $class?->section)" placeholder="e.g. A" />
        <x-input-error :messages="$errors->get('section')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="level" value="Level" />
        <x-text-input id="level" type="number" min="1" max="12" name="level" class="mt-1 block w-full" :value="old('level', $class?->level)" />
        <x-input-error :messages="$errors->get('level')" class="mt-2" />
    </div>
</div>
