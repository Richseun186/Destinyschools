<?php

namespace App\Policies;

use App\Models\AcademicSession;
use App\Models\User;

class AcademicSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AcademicSession $session): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('manage-academic');
    }

    public function update(User $user, AcademicSession $session): bool
    {
        return $user->can('manage-academic');
    }

    public function delete(User $user, AcademicSession $session): bool
    {
        return $user->can('manage-academic');
    }
}
