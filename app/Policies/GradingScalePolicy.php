<?php

namespace App\Policies;

use App\Models\GradingScale;
use App\Models\User;

class GradingScalePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, GradingScale $gradingScale): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('manage-grading');
    }

    public function update(User $user, GradingScale $gradingScale): bool
    {
        return $user->can('manage-grading');
    }

    public function delete(User $user, GradingScale $gradingScale): bool
    {
        return $user->can('manage-grading');
    }
}
