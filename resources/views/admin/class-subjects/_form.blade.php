@php($assignment = $assignment ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-input-label for="school_class_id" value="Class" />
        <x-select id="school_class_id" name="school_class_id" class="mt-1 block w-full" required>
            <option value="">Select class…</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected((int) old('school_class_id', $assignment?->school_class_id) === $class->id)>{{ $class->display_name }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('school_class_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="subject_id" value="Subject" />
        <x-select id="subject_id" name="subject_id" class="mt-1 block w-full" required>
            <option value="">Select subject…</option>
            @foreach ($subjects as $subject)
                <option value="{{ $subject->id }}" @selected((int) old('subject_id', $assignment?->subject_id) === $subject->id)>{{ $subject->name }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('subject_id')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="teacher_id" value="Teacher" />
        <x-select id="teacher_id" name="teacher_id" class="mt-1 block w-full" required>
            <option value="">Select teacher…</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}" @selected((int) old('teacher_id', $assignment?->teacher_id) === $teacher->id)>{{ $teacher->name }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('teacher_id')" class="mt-2" />
    </div>
</div>
