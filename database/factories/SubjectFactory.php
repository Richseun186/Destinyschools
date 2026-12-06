<?php

namespace Database\Factories;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Mathematics', 'English Language', 'Physics', 'Chemistry',
            'Biology', 'Economics', 'Geography', 'History', 'Civic Education',
            'Computer Science', 'Agricultural Science', 'Further Mathematics',
        ]);

        return [
            'name' => $name,
            'code' => strtoupper(fake()->unique()->lexify('???')).fake()->unique()->numberBetween(100, 999),
            'is_core' => fake()->boolean(70),
        ];
    }
}
