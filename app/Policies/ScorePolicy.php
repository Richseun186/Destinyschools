<?php

namespace App\Policies;

use App\Models\Score;
use App\Models\User;

class ScorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('enter-scores') || $user->can('view-results');
    }

    public function view(User $user, Score $score): bool
    {
        return $user->can('enter-scores') || $user->can('view-results');
    }

    public function create(User $user): bool
    {
        return $user->can('enter-scores');
    }

    public function update(User $user, Score $score): bool
    {
        return $user->can('enter-scores');
    }

    public function delete(User $user, Score $score): bool
    {
        return $user->can('enter-scores');
    }
}
