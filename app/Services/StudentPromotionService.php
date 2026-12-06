<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentPromotion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentPromotionService
{
    /**
     * Promote a batch of students to a new class.
     *
     * @param  array<int, int>  $studentIds
     * @return int number of students promoted
     */
    public function promote(array $studentIds, ?int $toClassId, ?int $sessionId, User $actor, ?string $remarks = null): int
    {
        $students = Student::query()->whereIn('id', $studentIds)->get();
        $promoted = 0;

        DB::transaction(function () use ($students, $toClassId, $sessionId, $actor, $remarks, &$promoted) {
            foreach ($students as $student) {
                StudentPromotion::query()->create([
                    'student_id' => $student->id,
                    'from_class_id' => $student->school_class_id,
                    'to_class_id' => $toClassId,
                    'academic_session_id' => $sessionId,
                    'promoted_by' => $actor->id,
                    'remarks' => $remarks,
                    'promoted_at' => now(),
                ]);

                $student->update(['school_class_id' => $toClassId]);
                $promoted++;

                activity('student')
                    ->performedOn($student)
                    ->causedBy($actor)
                    ->withProperties([
                        'from_class_id' => $student->getOriginal('school_class_id'),
                        'to_class_id' => $toClassId,
                    ])
                    ->log('promoted student');
            }
        });

        return $promoted;
    }

    /**
     * Promote every active student of one class to another class.
     */
    public function promoteClass(int $fromClassId, ?int $toClassId, ?int $sessionId, User $actor, ?string $remarks = null): int
    {
        $studentIds = Student::query()
            ->where('school_class_id', $fromClassId)
            ->where('status', Student::STATUS_ACTIVE)
            ->pluck('id')
            ->all();

        return $this->promote($studentIds, $toClassId, $sessionId, $actor, $remarks);
    }
}
