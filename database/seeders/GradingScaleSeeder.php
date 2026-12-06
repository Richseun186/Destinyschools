<?php

namespace Database\Seeders;

use App\Models\GradingScale;
use Illuminate\Database\Seeder;

class GradingScaleSeeder extends Seeder
{
    /**
     * Grading scale rows (min, max, grade, remark, grade point).
     *
     * @var array<int, array{0: float, 1: float, 2: string, 3: string, 4: float}>
     */
    public const SCALES = [
        [70, 100, 'A', 'Excellent', 5.00],
        [60, 69.99, 'B', 'Very Good', 4.00],
        [50, 59.99, 'C', 'Good', 3.00],
        [45, 49.99, 'D', 'Pass', 2.00],
        [40, 44.99, 'E', 'Fair', 1.00],
        [0, 39.99, 'F', 'Fail', 0.00],
    ];

    public function run(): void
    {
        foreach (self::SCALES as [$min, $max, $grade, $remark, $point]) {
            GradingScale::query()->updateOrCreate(
                ['grade' => $grade],
                [
                    'name' => $remark,
                    'min_score' => $min,
                    'max_score' => $max,
                    'remark' => $remark,
                    'grade_point' => $point,
                ],
            );
        }
    }
}
