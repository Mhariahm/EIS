<?php

namespace App\Policies;

use App\Models\AcademicTerm;
use App\Models\User;

class AcademicTermPolicy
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

    public function view(User $user, AcademicTerm $academicTerm): bool
    {
        return $user->canManageSchool();
    }

    public function update(User $user, AcademicTerm $academicTerm): bool
    {
        return $user->canManageSchool();
    }

    /** Un trimestre utilisé, ou le dernier d'une année publiée, ne peut pas être supprimé. */
    public function delete(User $user, AcademicTerm $academicTerm): bool
    {
        return $user->canManageSchool()
            && $academicTerm->events()->doesntExist()
            && ! ($academicTerm->year?->is_published && $academicTerm->year->terms()->count() === 1);
    }
}
