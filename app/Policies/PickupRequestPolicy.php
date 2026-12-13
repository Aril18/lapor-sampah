<?php

namespace App\Policies;

use App\Models\PickupRequest;
use App\Models\User;

class PickupRequestPolicy
{
    public function view(User $user, PickupRequest $pickup): bool { return $user->is_admin || $pickup->user_id === $user->id; }
    public function create(User $user): bool { return ! $user->is_admin; }
    public function decide(User $user, PickupRequest $pickup): bool { return ! $user->is_admin && $pickup->user_id === $user->id; }
    public function manage(User $user, PickupRequest $pickup): bool { return $user->is_admin; }
}
