<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\ClassSubject;
use App\Models\Score;
use App\Models\Student;
use App\Models\SubjectResult;
use App\Models\TermResult;
use Illuminate\Support\Facades\DB;

class ResultComputationService
{
    public function __construct(
        protected GradingService $grading,
        protected RankingService $ranking,
    ) {}

    /**
     * Compute per-subject totals, grades and subject positions for a class/term.
     */
    public function computeSubjectResults(int $classId, int $sessionId, int $termId): void
    {
        $students = $this->activeStudents($classId);

        if ($students->isEmpty()) {
            return;
        }

        $studentIds = $students->pluck('id')->all();
        $classSubjects = ClassSubject::query()->where('school_class_id', $classId)->get();

        foreach ($classSubjects as $classSubject) {
            $aggregates = Score::query()
                ->where('school_class_id', $classId)
                ->where('term_id', $termId)
                ->where('subject_id', $classSubject->subject_id)
                ->whereIn('student_id', $studentIds)
                ->groupBy('student_id')
                ->selectRaw('student_id, SUM(score) as total, SUM(max_score) as obtainable')
                ->get()
                ->keyBy('student_id');

            $values = [];
            $computed = [];

            foreach ($students as $student) {
                $aggregate = $aggregates->get($student->id);
                $total = (float) ($aggregate->total ?? 0);
                $obtainable = (float) ($aggregate->obtainable ?? 0);
                $percentage = $obtainable > 0 ? $total / $obtainable * 100 : 0.0;
                $scale = $this->grading->resolve($percentage);

                $values[$student->id] = $total;
                $computed[$student->id] = [
                    'total' => round($total, 2),
                    'obtainable' => round($obtainable, 2),
                    'grade' => $scale?->grade,
                    'grade_point' => $scale?->grade_point,
                    'remark' => $scale?->remark,
                    'offered' => $obtainable > 0,
                ];
            }

            $positions = $this->ranking->rank($values);

            foreach ($students as $student) {
                $row = $computed[$student->id];

                SubjectResult::query()->updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'subject_id' => $classSubject->subject_id,
                        'term_id' => $termId,
                    ],
                    [
                        'school_class_id' => $classId,
                        'academic_session_id' => $sessionId,
                        'total_score' => $row['total'],
                        'obtainable' => $row['obtainable'],
                        'grade' => $row['grade'],
                        'grade_point' => $row['grade_point'],
                        'remark' => $row['remark'],
                        'subject_position' => $row['offered'] ? $positions[$student->id] : null,
                        'is_offered' => $row['offered'],
                    ],
                );
            }
        }
    }

    /**
     * Compute totals, averages and tie-aware class positions for a class/term.
     */
    public function computeTermResults(int $classId, int $sessionId, int $termId): void
    {
        $students = $this->activeStudents($classId);

        if ($students->isEmpty()) {
            return;
        }

        $subjectRows = SubjectResult::query()
            ->where('school_class_id', $classId)
            ->where('term_id', $termId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->groupBy('student_id');

        $values = [];
        $computed = [];

        foreach ($students as $student) {
            $rows = ($subjectRows->get($student->id) ?? collect())->where('is_offered', true);
            $total = (float) $rows->sum('total_score');
            $obtainable = (float) $rows->sum('obtainable');
            $average = $obtainable > 0 ? $total / $obtainable * 100 : 0.0;
            $scale = $this->grading->resolve($average);

            $computed[$student->id] = [
                'subjects_offered' => $rows->count(),
                'total' => round($total, 2),
                'obtainable' => round($obtainable, 2),
                'average' => round($average, 2),
                'grade' => $scale?->grade,
                'grade_point' => $scale?->grade_point,
            ];

            if ($rows->count() > 0) {
                $values[$student->id] = $total;
            }
        }

        $positions = $this->ranking->rank($values);
        $classSize = count($values);

        foreach ($students as $student) {
            $row = $computed[$student->id];

            TermResult::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_session_id' => $sessionId,
                    'term_id' => $termId,
                ],
                [
                    'school_class_id' => $classId,
                    'subjects_offered' => $row['subjects_offered'],
                    'total_score' => $row['total'],
                    'total_obtainable' => $row['obtainable'],
                    'average' => $row['average'],
                    'grade' => $row['grade'],
                    'grade_point' => $row['grade_point'],
                    'class_position' => isset($values[$student->id]) ? $positions[$student->id] : null,
                    'class_size' => $classSize,
                ],
            );
        }
    }

    /**
     * Compute both subject and term results for a class/term.
     */
    public function computeClassResults(int $classId, int $sessionId, int $termId): void
    {
        DB::transaction(function () use ($classId, $sessionId, $termId) {
            $this->computeSubjectResults($classId, $sessionId, $termId);
            $this->computeTermResults($classId, $sessionId, $termId);
        });
    }

    /**
     * Cumulative/annual summary for a student across all terms of a session.
     *
     * @return array{terms: \Illuminate\Support\Collection<int, TermResult>, total_score: float, total_obtainable: float, average: float, grade: ?string, grade_point: ?float, terms_count: int}
     */
    public function annualSummary(Student $student, AcademicSession $session): array
    {
        $results = TermResult::query()
            ->where('student_id', $student->id)
            ->where('academic_session_id', $session->id)
            ->with('term')
            ->get()
            ->sortBy(fn (TermResult $result) => $result->term?->sequence);

        $total = (float) $results->sum('total_score');
        $obtainable = (float) $results->sum('total_obtainable');
        $average = $obtainable > 0 ? round($total / $obtainable * 100, 2) : 0.0;
        $scale = $this->grading->resolve($average);

        return [
            'terms' => $results,
            'total_score' => round($total, 2),
            'total_obtainable' => round($obtainable, 2),
            'average' => $average,
            'grade' => $scale?->grade,
            'grade_point' => $scale?->grade_point !== null ? (float) $scale->grade_point : null,
            'terms_count' => $results->count(),
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Student>
     */
    protected function activeStudents(int $classId)
    {
        return Student::query()
            ->where('school_class_id', $classId)
            ->where('status', Student::STATUS_ACTIVE)
            ->orderBy('id')
            ->get();
    }
}
