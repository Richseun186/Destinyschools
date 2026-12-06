<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GradingScaleRequest extends FormRequest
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
            'name' => ['nullable', 'string', 'max:255'],
            'min_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_score' => ['required', 'numeric', 'min:0', 'max:100', 'gte:min_score'],
            'grade' => ['required', 'string', 'max:5'],
            'remark' => ['required', 'string', 'max:255'],
            'grade_point' => ['nullable', 'numeric', 'min:0', 'max:10'],
        ];
    }
}
