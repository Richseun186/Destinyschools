<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TermRequest extends FormRequest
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
        $term = $this->route('term');
        $id = $term instanceof Model ? $term->getKey() : $term;
        $sessionId = $this->input('academic_session_id');

        return [
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('terms', 'name')->where('academic_session_id', $sessionId)->ignore($id),
            ],
            'sequence' => [
                'required', 'integer', 'min:1', 'max:10',
                Rule::unique('terms', 'sequence')->where('academic_session_id', $sessionId)->ignore($id),
            ],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['boolean'],
        ];
    }
}
