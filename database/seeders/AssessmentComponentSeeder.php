<?php

namespace Database\Seeders;

use App\Models\AssessmentComponent;
use Illuminate\Database\Seeder;

class AssessmentComponentSeeder extends Seeder
{
    /**
     * Default continuous-assessment breakdown.
     *
     * @var array<int, array{0: string, 1: float, 2: int, 3: bool}>
     */
    public const COMPONENTS = [
        ['CA1', 20, 1, false],
        ['CA2', 20, 2, false],
        ['Exam', 60, 3, true],
    ];

    public function run(): void
    {
        foreach (self::COMPONENTS as [$name, $max, $order, $isExam]) {
            AssessmentComponent::query()->updateOrCreate(
                ['name' => $name],
                ['max_score' => $max, 'sort_order' => $order, 'is_exam' => $isExam],
            );
        }
    }
}
