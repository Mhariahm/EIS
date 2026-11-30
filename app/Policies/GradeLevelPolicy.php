<?php

namespace App\Policies;

use App\Models\GradeLevel;
use App\Models\User;

class GradeLevelPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageSchool();
    }

    public function create(User $user): bool
    {
        return $user->canManageSchool();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->canManageSchool();
    }

    public function view(User $user, GradeLevel $gradeLevel): bool
    {
        return $user->canManageSchool();
    }

    public function update(User $user, GradeLevel $gradeLevel): bool
    {
        return $user->canManageSchool();
    }

    public function delete(User $user, GradeLevel $gradeLevel): bool
    {
        return $user->canManageSchool();
    }
}
