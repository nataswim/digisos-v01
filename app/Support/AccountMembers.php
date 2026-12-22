<?php

namespace App\Support;

use App\Models\Member;
use App\Models\PlanningSwimmer;
use App\Models\User;
use Illuminate\Support\Collection;

/** Fiches adhérent d'un compte : rattachées au compte, ou liées à un nageur rattaché au compte. */
class AccountMembers
{
    public static function for(User $user): Collection
    {
        $swimmerIds = PlanningSwimmer::linkedTo($user->id)->pluck('id');

        return Member::where(fn ($q) => $q->whereHas('users', fn ($u) => $u->where('users.id', $user->id))
            ->orWhereIn('planning_swimmer_id', $swimmerIds))
            ->orderBy('first_name')->get();
    }
}
