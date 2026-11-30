<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

/** Données personnelles des familles : administrateurs et secrétariat uniquement. */
class ContactMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageSchool();
    }

    public function view(User $user, ContactMessage $message): bool
    {
        return $user->canManageSchool();
    }

    /** Les messages viennent uniquement du site. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ContactMessage $message): bool
    {
        return $user->canManageSchool();
    }

    public function delete(User $user, ContactMessage $message): bool
    {
        return $user->canManageSchool();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function export(User $user): bool
    {
        return $user->canManageSchool();
    }
}
