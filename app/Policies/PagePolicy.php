<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/** Les pages ont une structure fixe : elles se modifient, mais ne se créent ni ne se suppriment. */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageContent();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    public function view(User $user, Page $page): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, Page $page): bool
    {
        return $user->canManageContent();
    }

    public function delete(User $user, Page $page): bool
    {
        return false;
    }
}
