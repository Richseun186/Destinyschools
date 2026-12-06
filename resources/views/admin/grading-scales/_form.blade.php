@php($scale = $scale ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-input-label for="name" value="Label (optional)" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $scale?->name)" placeholder="e.g. Excellent" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="min_score" value="Minimum score (%)" />
        <x-text-input id="min_score" type="number" step="0.01" min="0" max="100" name="min_score" class="mt-1 block w-full" :value="old('min_score', $scale?->min_score)" required />
        <x-input-error :messages="$errors->get('min_score')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="max_score" value="Maximum score (%)" />
        <x-text-input id="max_score" type="number" step="0.01" min="0" max="100" name="max_score" class="mt-1 block w-full" :value="old('max_score', $scale?->max_score)" required />
        <x-input-error :messages="$errors->get('max_score')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="grade" value="Grade" />
        <x-text-input id="grade" name="grade" class="mt-1 block w-full" :value="old('grade', $scale?->grade)" required placeholder="e.g. A" />
        <x-input-error :messages="$errors->get('grade')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="grade_point" value="Grade point" />
        <x-text-input id="grade_point" type="number" step="0.01" min="0" max="10" name="grade_point" class="mt-1 block w-full" :value="old('grade_point', $scale?->grade_point)" />
        <x-input-error :messages="$errors->get('grade_point')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="remark" value="Remark" />
        <x-text-input id="remark" name="remark" class="mt-1 block w-full" :value="old('remark', $scale?->remark)" required />
        <x-input-error :messages="$errors->get('remark')" class="mt-2" />
    </div>
</div>
