<?php

namespace App\Policies;

use App\Models\ActivityEntry;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ActivityEntryPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ActivityEntry $activityEntry): Response
    {
        return $user->id === $activityEntry->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->status !== 'deletion_pending';
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ActivityEntry $activityEntry): Response
    {
        return $user->id === $activityEntry->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ActivityEntry $activityEntry): Response
    {
        return $user->id === $activityEntry->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ActivityEntry $activityEntry): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ActivityEntry $activityEntry): bool
    {
        return false;
    }
}
