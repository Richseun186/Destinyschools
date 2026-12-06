<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssessmentComponentRequest extends FormRequest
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
        $component = $this->route('assessment_component');
        $id = $component instanceof Model ? $component->getKey() : $component;

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('assessment_components', 'name')->ignore($id)],
            'max_score' => ['required', 'numeric', 'min:1', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99'],
            'is_exam' => ['boolean'],
        ];
    }
}
