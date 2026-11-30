<?php

namespace App\Policies;

use App\Models\CalendarEvent;
use App\Models\User;

class CalendarEventPolicy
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
        return false;
    }

    public function view(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->canManageSchool();
    }

    public function update(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->canManageSchool();
    }

    public function delete(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->canManageSchool();
    }
}
