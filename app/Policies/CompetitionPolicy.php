<?php

namespace App\Policies;

use App\Models\Competition;
use App\Models\User;

class CompetitionPolicy
{
    public function declareWinner(User $user, Competition $competition): bool
    {
        return $user->is_active
            && ! $user->isAdmin()
            && in_array($competition->status, ['published', 'closed'], true)
            && $competition->published_at !== null
            && $competition->ends_at?->isPast()
            && $user->organizations()->whereKey($competition->organization_id)->exists();
    }
}
