<?php

namespace App\Policies;

use App\Models\Campus;
use App\Models\User;

/** Réservé aux administrateurs. Le campus principal et un campus utilisé ne peuvent pas être supprimés. */
class CampusPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Campus $campus): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Campus $campus): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Campus $campus): bool
    {
        return $user->isAdmin()
            && ! $campus->is_primary
            && $campus->academicYears()->doesntExist()
            && $campus->gradeLevels()->doesntExist()
            && $campus->admissionItems()->doesntExist();
    }
}
