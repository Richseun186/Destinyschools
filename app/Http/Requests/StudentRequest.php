<?php

namespace App\Http\Requests;

use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $student = $this->route('student');
        $id = $student instanceof Model ? $student->getKey() : $student;

        return [
            'admission_number' => ['required', 'string', 'max:50', Rule::unique('students', 'admission_number')->ignore($id)],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'other_names' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:50'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in([
                Student::STATUS_ACTIVE,
                Student::STATUS_GRADUATED,
                Student::STATUS_WITHDRAWN,
                Student::STATUS_SUSPENDED,
            ])],
            'enrolled_at' => ['nullable', 'date'],
        ];
    }
}
