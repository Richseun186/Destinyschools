<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PromoteStudentsRequest extends FormRequest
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
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'to_class_id' => ['nullable', 'exists:school_classes,id'],
            'academic_session_id' => ['nullable', 'exists:academic_sessions,id'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ];
    }
}
