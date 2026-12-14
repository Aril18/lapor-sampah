<?php

namespace App\Policies;

use App\Models\PickupRequest;
use App\Models\User;

class PickupRequestPolicy
{
    public function view(User $user, PickupRequest $pickup): bool { return $user->is_admin || $pickup->user_id === $user->id; }
    public function create(User $user): bool { return ! $user->is_admin && ! $user->isStaff(); }
    public function decide(User $user, PickupRequest $pickup): bool { return ! $user->is_admin && ! $user->isStaff() && $pickup->user_id === $user->id; }
    public function manage(User $user, PickupRequest $pickup): bool { return $user->is_admin; }

    public function work(User $user, PickupRequest $pickup): bool
    {
        return $user->isStaff() && $user->collectionStaff->active
            && $pickup->staff_id === $user->collectionStaff->id
            && in_array($pickup->status, ['scheduled', 'collecting', 'completed'], true);
    }

    public function progress(User $user, PickupRequest $pickup): bool
    {
        return $user->is_admin || $this->work($user, $pickup);
    }

    public function viewCompletion(User $user, PickupRequest $pickup): bool
    {
        return $this->view($user, $pickup) || $this->work($user, $pickup);
    }
}
