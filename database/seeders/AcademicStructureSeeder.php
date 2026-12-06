<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    /**
     * @var array<int, array{0: string, 1: int}>
     */
    private const TERMS = [
        ['First Term', 1],
        ['Second Term', 2],
        ['Third Term', 3],
    ];

    /**
     * @var array<int, array{0: string, 1: string, 2: int}>
     */
    private const CLASSES = [
        ['JSS 1', 'A', 1],
        ['JSS 1', 'B', 1],
        ['JSS 2', 'A', 2],
        ['JSS 3', 'A', 3],
        ['SSS 1', 'A', 4],
        ['SSS 2', 'A', 5],
    ];

    /**
     * subject name => [code, is_core, junior_only]
     *
     * @var array<string, array{0: string, 1: bool, 2: bool}>
     */
    private const SUBJECTS = [
        'Mathematics' => ['MTH', true, false],
        'English Language' => ['ENG', true, false],
        'Civic Education' => ['CVE', true, false],
        'Computer Studies' => ['CMP', true, false],
        'Basic Science' => ['BSC', true, true],
        'Social Studies' => ['SOS', true, true],
        'Physics' => ['PHY', true, false],
        'Chemistry' => ['CHM', true, false],
        'Biology' => ['BIO', true, false],
    ];

    public function run(): void
    {
        $session = AcademicSession::query()->firstOrCreate(
            ['name' => '2025/2026'],
            ['start_date' => '2025-09-01', 'end_date' => '2026-07-31', 'is_current' => true],
        );

        foreach (self::TERMS as [$name, $sequence]) {
            Term::query()->firstOrCreate(
                ['academic_session_id' => $session->id, 'name' => $name],
                [
                    'sequence' => $sequence,
                    'is_current' => $sequence === 1,
                    'start_date' => now()->startOfYear()->addMonths(($sequence - 1) * 4),
                    'end_date' => now()->startOfYear()->addMonths($sequence * 4),
                ],
            );
        }

        foreach (self::CLASSES as [$name, $section, $level]) {
            SchoolClass::query()->firstOrCreate(
                ['name' => $name, 'section' => $section],
                ['level' => $level],
            );
        }

        $subjects = collect(self::SUBJECTS)->map(fn (array $meta, string $name) => Subject::query()->firstOrCreate(
            ['code' => $meta[0]],
            ['name' => $name, 'is_core' => $meta[1]],
        ));

        $teachers = User::query()->role('teacher')->get();
        if ($teachers->isEmpty()) {
            return;
        }

        $index = 0;

        foreach (SchoolClass::all() as $class) {
            $isJunior = ($class->level ?? 6) <= 3;

            foreach ($subjects as $name => $subject) {
                $meta = self::SUBJECTS[$name];

                // Junior-only subjects are not offered by senior classes.
                if ($meta[2] && ! $isJunior) {
                    continue;
                }

                ClassSubject::query()->firstOrCreate(
                    ['school_class_id' => $class->id, 'subject_id' => $subject->id],
                    ['teacher_id' => $teachers[$index++ % $teachers->count()]->id],
                );
            }
        }
    }
}
