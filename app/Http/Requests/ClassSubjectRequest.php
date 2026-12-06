<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassSubjectRequest extends FormRequest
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
        return [
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => [
                'required', 'exists:subjects,id',
                Rule::unique('class_subjects', 'subject_id')
                    ->where('school_class_id', $this->input('school_class_id')),
            ],
            'teacher_id' => ['required', 'exists:users,id'],
        ];
    }
}
