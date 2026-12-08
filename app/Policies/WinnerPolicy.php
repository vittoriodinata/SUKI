<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Winner;

class WinnerPolicy
{
    public function moderate(User $user, Winner $winner): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
