@php($student = $student ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <x-input-label for="admission_number" value="Admission number" />
        <x-text-input id="admission_number" name="admission_number" class="mt-1 block w-full" :value="old('admission_number', $student?->admission_number)" required />
        <x-input-error :messages="$errors->get('admission_number')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="school_class_id" value="Class" />
        <x-select id="school_class_id" name="school_class_id" class="mt-1 block w-full">
            <option value="">Unassigned</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected((int) old('school_class_id', $student?->school_class_id) === $class->id)>{{ $class->display_name }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('school_class_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="first_name" value="First name" />
        <x-text-input id="first_name" name="first_name" class="mt-1 block w-full" :value="old('first_name', $student?->first_name)" required />
        <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="last_name" value="Last name" />
        <x-text-input id="last_name" name="last_name" class="mt-1 block w-full" :value="old('last_name', $student?->last_name)" required />
        <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="other_names" value="Other names" />
        <x-text-input id="other_names" name="other_names" class="mt-1 block w-full" :value="old('other_names', $student?->other_names)" />
        <x-input-error :messages="$errors->get('other_names')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="gender" value="Gender" />
        <x-select id="gender" name="gender" class="mt-1 block w-full">
            <option value="">Select…</option>
            @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                <option value="{{ $value }}" @selected(old('gender', $student?->gender) === $value)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('gender')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="date_of_birth" value="Date of birth" />
        <x-text-input id="date_of_birth" type="date" name="date_of_birth" class="mt-1 block w-full"
            :value="old('date_of_birth', optional($student?->date_of_birth)->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('date_of_birth')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="enrolled_at" value="Enrolled on" />
        <x-text-input id="enrolled_at" type="date" name="enrolled_at" class="mt-1 block w-full"
            :value="old('enrolled_at', optional($student?->enrolled_at)->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('enrolled_at')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="status" value="Status" />
        <x-select id="status" name="status" class="mt-1 block w-full">
            @foreach (['active' => 'Active', 'graduated' => 'Graduated', 'withdrawn' => 'Withdrawn', 'suspended' => 'Suspended'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $student?->status ?? 'active') === $value)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="guardian_name" value="Guardian name" />
        <x-text-input id="guardian_name" name="guardian_name" class="mt-1 block w-full" :value="old('guardian_name', $student?->guardian_name)" />
        <x-input-error :messages="$errors->get('guardian_name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="guardian_phone" value="Guardian phone" />
        <x-text-input id="guardian_phone" name="guardian_phone" class="mt-1 block w-full" :value="old('guardian_phone', $student?->guardian_phone)" />
        <x-input-error :messages="$errors->get('guardian_phone')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="guardian_email" value="Guardian email" />
        <x-text-input id="guardian_email" type="email" name="guardian_email" class="mt-1 block w-full" :value="old('guardian_email', $student?->guardian_email)" />
        <x-input-error :messages="$errors->get('guardian_email')" class="mt-2" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="address" value="Address" />
        <x-text-input id="address" name="address" class="mt-1 block w-full" :value="old('address', $student?->address)" />
        <x-input-error :messages="$errors->get('address')" class="mt-2" />
    </div>
</div>
