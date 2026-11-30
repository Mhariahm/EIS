<?php

namespace App\Policies;

use App\Models\GalleryPhoto;
use App\Models\User;

class GalleryPhotoPolicy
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

    public function view(User $user, GalleryPhoto $galleryPhoto): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, GalleryPhoto $galleryPhoto): bool
    {
        return $user->canManageContent();
    }

    public function delete(User $user, GalleryPhoto $galleryPhoto): bool
    {
        return $user->canManageContent();
    }
}
