<?php

namespace App\Policies;

use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    public function view(User $user, Laporan $laporan): bool
    {
        return $user->is_admin || $laporan->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return ! $user->isStaff();
    }

    public function update(User $user, Laporan $laporan): bool
    {
        return $user->is_admin || ($laporan->user_id === $user->id && $laporan->status === 'Baru');
    }

    public function delete(User $user, Laporan $laporan): bool
    {
        return $this->update($user, $laporan);
    }

    public function updateStatus(User $user, Laporan $laporan): bool
    {
        return $user->is_admin === true;
    }
}
