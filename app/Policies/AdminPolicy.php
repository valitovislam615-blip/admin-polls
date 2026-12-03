<?php

namespace App\Policies;

use App\Models\User;

class AdminPolicy
{
    public function viewAdmin(User $user): bool
    {
        return $user->isAdmin() || $user->isAnalyst();
    }

    public function mutate(User $user): bool
    {
        return $user->isAdmin();
    }
}
