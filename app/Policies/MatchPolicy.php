<?php

namespace App\Policies;

use App\Models\TeamMatch;
use App\Models\User;

class MatchPolicy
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
    public function view(User $user, TeamMatch $match): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isCoachOrCaptain();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, TeamMatch $match): bool
    {
        return $user->isCoachOrCaptain();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, TeamMatch $match): bool
    {
        return $user->isCoachOrCaptain();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, TeamMatch $match): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, TeamMatch $match): bool
    {
        return false;
    }

    public function updateStats(User $user, TeamMatch $match): bool
    {
        return $user->isCoachOrCaptain();
    }
}
