<?php

namespace App\Policies;

use App\Models\NewsletterSubscriber;
use App\Models\User;

/** Réservé aux administrateurs. Une inscription ne peut venir que de la personne elle-même. */
class NewsletterSubscriberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, NewsletterSubscriber $subscriber): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, NewsletterSubscriber $subscriber): bool
    {
        return false;
    }

    public function delete(User $user, NewsletterSubscriber $subscriber): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function export(User $user): bool
    {
        return $user->isAdmin();
    }
}
