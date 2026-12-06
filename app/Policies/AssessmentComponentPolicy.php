<?php

namespace App\Policies;

use App\Models\AssessmentComponent;
use App\Models\User;

class AssessmentComponentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AssessmentComponent $component): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('manage-assessments');
    }

    public function update(User $user, AssessmentComponent $component): bool
    {
        return $user->can('manage-assessments');
    }

    public function delete(User $user, AssessmentComponent $component): bool
    {
        return $user->can('manage-assessments');
    }
}
