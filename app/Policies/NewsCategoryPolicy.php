<?php

namespace App\Policies;

use App\Models\NewsCategory;
use App\Models\User;

class NewsCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageContent();
    }

    public function view(User $user, NewsCategory $category): bool
    {
        return $user->canManageContent();
    }

    public function create(User $user): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, NewsCategory $category): bool
    {
        return $user->canManageContent();
    }

    /** Une catégorie utilisée ne peut pas être supprimée. */
    public function delete(User $user, NewsCategory $category): bool
    {
        return $user->canManageContent() && $category->posts()->doesntExist();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
