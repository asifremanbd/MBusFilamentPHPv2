<?php

namespace App\Policies;

use App\Models\NotificationTarget;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotificationTargetPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Both admin and operator can view notification targets
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, NotificationTarget $notificationTarget): bool
    {
        return true; // Both admin and operator can view individual notification targets
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, NotificationTarget $notificationTarget): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, NotificationTarget $notificationTarget): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, NotificationTarget $notificationTarget): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, NotificationTarget $notificationTarget): bool
    {
        return $user->isAdmin();
    }
}