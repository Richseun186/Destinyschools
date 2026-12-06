<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-students') || $user->can('enter-scores');
    }

    public function view(User $user, Student $student): bool
    {
        return $user->can('manage-students')
            || $user->can('enter-scores')
            || $this->owns($user, $student);
    }

    public function create(User $user): bool
    {
        return $user->can('manage-students');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->can('manage-students');
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->can('manage-students');
    }

    public function restore(User $user, Student $student): bool
    {
        return $user->can('manage-students');
    }

    public function forceDelete(User $user, Student $student): bool
    {
        return $user->can('manage-students');
    }

    private function owns(User $user, Student $student): bool
    {
        return $user->student?->id === $student->id
            || $user->wards()->whereKey($student->id)->exists();
    }
}
