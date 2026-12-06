<?php

namespace App\Policies;

use App\Models\Term;
use App\Models\User;

class TermPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Term $term): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('manage-academic');
    }

    public function update(User $user, Term $term): bool
    {
        return $user->can('manage-academic');
    }

    public function delete(User $user, Term $term): bool
    {
        return $user->can('manage-academic');
    }
}
