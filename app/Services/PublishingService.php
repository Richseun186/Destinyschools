<?php

namespace App\Services;

use App\Events\ResultsPublished;
use App\Exceptions\InvalidResultTransitionException;
use App\Exceptions\ResultsLockedException;
use App\Models\AcademicSession;
use App\Models\ResultSheet;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\TermResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PublishingService
{
    public function __construct(
        protected ResultComputationService $computation,
    ) {}

    /**
     * Teacher marks a sheet as submitted for review.
     */
    public function submit(ResultSheet $sheet, User $actor): ResultSheet
    {
        if ($sheet->status !== ResultSheet::STATUS_DRAFT) {
            throw InvalidResultTransitionException::make($sheet->status, ResultSheet::STATUS_SUBMITTED);
        }

        $this->compute($sheet);

        $sheet->update([
            'status' => ResultSheet::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->log('submitted results', $sheet, $actor);

        return $sheet->refresh();
    }

    /**
     * Admin approves a submitted sheet.
     */
    public function approve(ResultSheet $sheet, User $actor): ResultSheet
    {
        if ($sheet->status !== ResultSheet::STATUS_SUBMITTED) {
            throw InvalidResultTransitionException::make($sheet->status, ResultSheet::STATUS_APPROVED);
        }

        $sheet->update([
            'status' => ResultSheet::STATUS_APPROVED,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        $this->log('approved results', $sheet, $actor);

        return $sheet->refresh();
    }

    /**
     * Admin publishes an approved sheet, locking it from further edits.
     */
    public function publishSheet(ResultSheet $sheet, User $actor): ResultSheet
    {
        if ($sheet->status !== ResultSheet::STATUS_APPROVED) {
            throw InvalidResultTransitionException::make($sheet->status, ResultSheet::STATUS_PUBLISHED);
        }

        $sheet->update([
            'status' => ResultSheet::STATUS_PUBLISHED,
            'published_by' => $actor->id,
            'published_at' => now(),
        ]);

        $this->log('published results', $sheet, $actor);

        return $sheet->refresh();
    }

    /**
     * Publish every approved sheet for a class/term and release term results.
     *
     * @return int number of sheets published
     */
    public function publishTerm(int $classId, int $sessionId, int $termId, User $actor): int
    {
        $sheets = ResultSheet::query()
            ->where('school_class_id', $classId)
            ->where('academic_session_id', $sessionId)
            ->where('term_id', $termId)
            ->get();

        $notApproved = $sheets->where('status', '!=', ResultSheet::STATUS_APPROVED)
            ->where('status', '!=', ResultSheet::STATUS_PUBLISHED);

        if ($sheets->isEmpty() || $notApproved->isNotEmpty()) {
            throw InvalidResultTransitionException::make('incomplete', ResultSheet::STATUS_PUBLISHED);
        }

        $published = DB::transaction(function () use ($sheets, $actor, $classId, $sessionId, $termId) {
            $count = 0;

            foreach ($sheets as $sheet) {
                if ($sheet->status !== ResultSheet::STATUS_PUBLISHED) {
                    $this->publishSheet($sheet, $actor);
                    $count++;
                }
            }

            TermResult::query()
                ->where('school_class_id', $classId)
                ->where('academic_session_id', $sessionId)
                ->where('term_id', $termId)
                ->update([
                    'status' => TermResult::STATUS_PUBLISHED,
                    'published_by' => $actor->id,
                    'published_at' => now(),
                ]);

            return $count;
        });

        ResultsPublished::dispatch(
            SchoolClass::findOrFail($classId),
            AcademicSession::findOrFail($sessionId),
            Term::findOrFail($termId),
        );

        return $published;
    }

    /**
     * Admin unlocks a published sheet so it can be edited again (audited).
     */
    public function unlock(ResultSheet $sheet, User $actor, string $reason): ResultSheet
    {
        if ($sheet->status !== ResultSheet::STATUS_PUBLISHED) {
            throw InvalidResultTransitionException::make($sheet->status, ResultSheet::STATUS_APPROVED);
        }

        $sheet->update([
            'status' => ResultSheet::STATUS_APPROVED,
            'unlocked_at' => now(),
            'unlock_reason' => $reason,
        ]);

        $this->log('unlocked published results', $sheet, $actor, ['reason' => $reason]);

        return $sheet->refresh();
    }

    protected function compute(ResultSheet $sheet): void
    {
        $this->computation->computeSubjectResults(
            $sheet->school_class_id,
            $sheet->academic_session_id,
            $sheet->term_id,
        );
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    protected function log(string $description, ResultSheet $sheet, User $actor, array $properties = []): void
    {
        activity('result-sheet')
            ->performedOn($sheet)
            ->causedBy($actor)
            ->withProperties(array_merge([
                'class_id' => $sheet->school_class_id,
                'subject_id' => $sheet->subject_id,
                'term_id' => $sheet->term_id,
            ], $properties))
            ->log($description);
    }
}
