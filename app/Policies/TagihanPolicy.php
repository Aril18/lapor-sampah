<?php

namespace App\Policies;

use App\Models\Tagihan;
use App\Models\User;

class TagihanPolicy
{
    public function view(User $user, Tagihan $tagihan): bool
    {
        return $user->is_admin || $tagihan->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function cancel(User $user, Tagihan $tagihan): bool
    {
        return $user->is_admin && $tagihan->status === 'unpaid' && $tagihan->pickup_request_id === null;
    }

    public function pay(User $user, Tagihan $tagihan): bool
    {
        return $tagihan->user_id === $user->id && $tagihan->status === 'unpaid';
    }
}
