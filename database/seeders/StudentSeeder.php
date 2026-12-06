<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    private const STUDENTS_PER_CLASS = 5;

    public function run(): void
    {
        foreach (SchoolClass::all() as $class) {
            Student::factory()
                ->count(self::STUDENTS_PER_CLASS)
                ->create(['school_class_id' => $class->id]);
        }

        // Give the demo student a login account.
        $student = Student::query()->orderBy('id')->first();
        if ($student) {
            $user = User::query()->firstOrCreate(
                ['email' => 'student@example.com'],
                ['name' => $student->full_name, 'password' => Hash::make('password'), 'is_active' => true],
            );
            $user->assignRole('student');
            $student->update(['user_id' => $user->id]);
        }

        // Link the demo parent to the first few students.
        $parent = User::query()->where('email', 'parent@example.com')->first();
        if ($parent) {
            $wards = Student::query()->orderBy('id')->limit(2)->get();
            foreach ($wards as $index => $ward) {
                $parent->wards()->syncWithoutDetaching([
                    $ward->id => ['relationship' => $index === 0 ? 'father' : 'mother'],
                ]);
            }
        }
    }
}
