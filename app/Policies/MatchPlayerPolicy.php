<?php

namespace App\Policies;

use App\Models\User;

class MatchPlayerPolicy
{
    public function update(User $user): bool
    {
        return $user->isCoachOrCaptain();
    }

    public function create(User $user): bool
    {
        return $user->isCoachOrCaptain();
    }
}
