<?php

namespace App\Policies;

use App\Models\GalleryAlbum;
use App\Models\User;

class GalleryAlbumPolicy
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
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->canManageContent();
    }

    public function view(User $user, GalleryAlbum $galleryAlbum): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, GalleryAlbum $galleryAlbum): bool
    {
        return $user->canManageContent();
    }

    /** Un album doit être vide pour être supprimé. */
    public function delete(User $user, GalleryAlbum $galleryAlbum): bool
    {
        return $user->canManageContent() && $galleryAlbum->photos()->doesntExist();
    }
}
