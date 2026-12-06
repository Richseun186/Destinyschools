<?php

namespace App\Http\Requests;

use App\Models\AssessmentComponent;
use App\Models\ResultSheet;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ScoreGridRequest extends FormRequest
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
            'grid' => ['required', 'array'],
            'grid.*' => ['array'],
            'grid.*.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $sheet = $this->route('result_sheet');

            if (! $sheet instanceof ResultSheet) {
                return;
            }

            $maxScores = AssessmentComponent::query()->pluck('max_score', 'id');

            foreach ((array) $this->input('grid', []) as $studentId => $componentScores) {
                foreach ((array) $componentScores as $componentId => $score) {
                    if ($score === null || $score === '' || ! is_numeric($score)) {
                        continue;
                    }

                    $max = (float) ($maxScores[(int) $componentId] ?? 0);

                    if ((float) $score > $max) {
                        $validator->errors()->add(
                            "grid.{$studentId}.{$componentId}",
                            "Score may not be greater than {$max}.",
                        );
                    }
                }
            }
        });
    }
}
