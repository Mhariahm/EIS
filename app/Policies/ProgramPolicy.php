<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\User;

class ProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageContent();
    }

    public function create(User $user): bool
    {
        return $user->canManageContent();
    }

    public function deleteAny(User $user): bool
    {
        return $user->canManageContent();
    }

    public function reorder(User $user): bool
    {
        return $user->canManageContent();
    }

    public function view(User $user, Program $program): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, Program $program): bool
    {
        return $user->canManageContent();
    }

    public function delete(User $user, Program $program): bool
    {
        return $user->canManageContent();
    }
}
