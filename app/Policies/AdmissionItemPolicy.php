<?php

namespace App\Policies;

use App\Models\AdmissionItem;
use App\Models\User;

class AdmissionItemPolicy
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

    public function view(User $user, AdmissionItem $admissionItem): bool
    {
        return $user->canManageSchool();
    }

    public function update(User $user, AdmissionItem $admissionItem): bool
    {
        return $user->canManageSchool();
    }

    public function delete(User $user, AdmissionItem $admissionItem): bool
    {
        return $user->canManageSchool();
    }
}
