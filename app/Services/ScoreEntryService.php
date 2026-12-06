<?php

namespace App\Services;

use App\Exceptions\ResultsLockedException;
use App\Models\AssessmentComponent;
use App\Models\ClassSubject;
use App\Models\ResultSheet;
use App\Models\Score;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScoreEntryService
{
    /**
     * Locate (or create) the result sheet for a class-subject-term.
     */
    public function ensureSheet(int $classId, int $subjectId, int $sessionId, int $termId, ?int $teacherId = null): ResultSheet
    {
        $teacherId ??= ClassSubject::query()
            ->where('school_class_id', $classId)
            ->where('subject_id', $subjectId)
            ->value('teacher_id');

        return ResultSheet::query()->firstOrCreate(
            [
                'school_class_id' => $classId,
                'subject_id' => $subjectId,
                'term_id' => $termId,
            ],
            [
                'academic_session_id' => $sessionId,
                'teacher_id' => $teacherId,
                'status' => ResultSheet::STATUS_DRAFT,
            ],
        );
    }

    /**
     * Persist a bulk entry grid.
     *
     * @param  array<int, array<int, int|float|string|null>>  $grid  [studentId => [componentId => score]]
     * @return int number of stored score rows
     *
     * @throws ResultsLockedException
     * @throws ValidationException
     */
    public function store(ResultSheet $sheet, array $grid, User $actor): int
    {
        if ($sheet->isLocked()) {
            throw ResultsLockedException::forSheet($sheet->subject?->name);
        }

        $components = AssessmentComponent::query()->pluck('max_score', 'id');
        $studentIds = Student::query()
            ->where('school_class_id', $sheet->school_class_id)
            ->where('status', Student::STATUS_ACTIVE)
            ->pluck('id')
            ->all();

        $errors = [];
        $rows = [];
        $count = 0;

        foreach ($grid as $studentId => $componentScores) {
            if (! in_array((int) $studentId, $studentIds, true)) {
                continue;
            }

            foreach ((array) $componentScores as $componentId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }

                $max = (float) ($components[(int) $componentId] ?? 0);

                if (! is_numeric($score)) {
                    $errors["grid.{$studentId}.{$componentId}"] = 'Score must be a number.';

                    continue;
                }

                $value = (float) $score;

                if ($value < 0 || $value > $max) {
                    $errors["grid.{$studentId}.{$componentId}"] = "Score must be between 0 and {$max}.";

                    continue;
                }

                $rows[] = [
                    'student_id' => (int) $studentId,
                    'assessment_component_id' => (int) $componentId,
                    'score' => $value,
                    'max_score' => $max,
                ];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $totalObtainable = (float) $components->sum();

        DB::transaction(function () use ($sheet, $rows, $actor, $totalObtainable, &$count) {
            foreach ($rows as $row) {
                Score::query()->updateOrCreate(
                    [
                        'student_id' => $row['student_id'],
                        'subject_id' => $sheet->subject_id,
                        'term_id' => $sheet->term_id,
                        'assessment_component_id' => $row['assessment_component_id'],
                    ],
                    [
                        'school_class_id' => $sheet->school_class_id,
                        'academic_session_id' => $sheet->academic_session_id,
                        'score' => $row['score'],
                        'max_score' => $row['max_score'],
                        'entered_by' => $actor->id,
                    ],
                );

                $count++;
            }

            $sheet->update([
                'total_obtainable' => $totalObtainable,
            ]);
        });

        return $count;
    }
}
