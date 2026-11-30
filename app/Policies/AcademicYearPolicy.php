<?php

namespace App\Policies;

use App\Models\AcademicYear;
use App\Models\User;

class AcademicYearPolicy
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
        return false;
    }

    public function view(User $user, AcademicYear $academicYear): bool
    {
        return $user->canManageSchool();
    }

    public function update(User $user, AcademicYear $academicYear): bool
    {
        return $user->canManageSchool();
    }

    /** Seule une année masquée et vide peut être supprimée. */
    public function delete(User $user, AcademicYear $academicYear): bool
    {
        return $user->canManageSchool()
            && ! $academicYear->is_published
            && $academicYear->terms()->doesntExist()
            && $academicYear->events()->doesntExist();
    }
}
