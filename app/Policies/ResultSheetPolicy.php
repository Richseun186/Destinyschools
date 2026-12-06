<?php

namespace App\Policies;

use App\Models\ResultSheet;
use App\Models\User;

class ResultSheetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('enter-scores')
            || $user->can('publish-results')
            || $user->can('view-results');
    }

    public function view(User $user, ResultSheet $sheet): bool
    {
        return $user->can('publish-results')
            || $user->can('view-results')
            || $this->teaches($user, $sheet);
    }

    public function create(User $user): bool
    {
        return $user->can('enter-scores');
    }

    /**
     * Enter or edit scores on a sheet (must be unlocked).
     */
    public function update(User $user, ResultSheet $sheet): bool
    {
        return $user->can('enter-scores')
            && ! $sheet->isLocked()
            && ($user->can('publish-results') || $this->teaches($user, $sheet));
    }

    public function enterScores(User $user, ResultSheet $sheet): bool
    {
        return $this->update($user, $sheet);
    }

    public function submit(User $user, ResultSheet $sheet): bool
    {
        return $user->can('enter-scores')
            && $sheet->status === ResultSheet::STATUS_DRAFT
            && ($user->can('publish-results') || $this->teaches($user, $sheet));
    }

    public function approve(User $user, ResultSheet $sheet): bool
    {
        return $user->can('publish-results')
            && $sheet->status === ResultSheet::STATUS_SUBMITTED;
    }

    public function publish(User $user, ResultSheet $sheet): bool
    {
        return $user->can('publish-results')
            && $sheet->status === ResultSheet::STATUS_APPROVED;
    }

    public function unlock(User $user, ResultSheet $sheet): bool
    {
        return $user->can('unlock-results') && $sheet->isLocked();
    }

    public function delete(User $user, ResultSheet $sheet): bool
    {
        return $user->can('manage-classes') && ! $sheet->isLocked();
    }

    private function teaches(User $user, ResultSheet $sheet): bool
    {
        return $user->isTeacher()
            && $user->classSubjects()
                ->where('school_class_id', $sheet->school_class_id)
                ->where('subject_id', $sheet->subject_id)
                ->exists();
    }
}
