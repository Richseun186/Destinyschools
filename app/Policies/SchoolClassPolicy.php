<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SchoolClass $schoolClass): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('manage-classes');
    }

    public function update(User $user, SchoolClass $schoolClass): bool
    {
        return $user->can('manage-classes');
    }

    public function delete(User $user, SchoolClass $schoolClass): bool
    {
        return $user->can('manage-classes');
    }
}
