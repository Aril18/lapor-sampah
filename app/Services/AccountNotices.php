<?php

namespace App\Services;

use App\Models\AccountNotice;
use App\Models\User;

class AccountNotices
{
    public function send(int $userId, string $key, string $message, array $parameters, string $target): void
    {
        // Target hanya berasal dari named route aplikasi. Kunci unik membuat callback berulang tetap idempoten.
        if (! str_starts_with($target, '/') || str_starts_with($target, '//')) throw new \InvalidArgumentException('Internal route required.');
        AccountNotice::query()->insertOrIgnore(['user_id' => $userId, 'event_key' => $key,
            'message' => $message, 'parameters' => json_encode($parameters, JSON_THROW_ON_ERROR),
            'target' => $target, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function admins(string $key, string $message, array $parameters, string $target): void
    {
        foreach (User::query()->where('is_admin', true)->pluck('id') as $id) $this->send($id, $key, $message, $parameters, $target);
    }
}
