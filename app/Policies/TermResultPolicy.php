<?php

namespace App\Policies;

use App\Models\TermResult;
use App\Models\User;

class TermResultPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-results') || $user->can('view-own-results');
    }

    public function view(User $user, TermResult $result): bool
    {
        if ($user->can('view-results') || $user->can('publish-results')) {
            return true;
        }

        return $result->isPublished() && $this->owns($user, $result);
    }

    public function update(User $user, TermResult $result): bool
    {
        return $user->can('publish-results') && ! $result->isPublished();
    }

    public function delete(User $user, TermResult $result): bool
    {
        return $user->can('publish-results');
    }

    private function owns(User $user, TermResult $result): bool
    {
        return $user->student?->id === $result->student_id
            || $user->wards()->whereKey($result->student_id)->exists();
    }
}
