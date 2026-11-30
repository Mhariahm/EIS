<?php

namespace App\Policies;

use App\Models\Stat;
use App\Models\User;

class StatPolicy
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

    public function view(User $user, Stat $stat): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, Stat $stat): bool
    {
        return $user->canManageContent();
    }

    public function delete(User $user, Stat $stat): bool
    {
        return $user->canManageContent();
    }
}
