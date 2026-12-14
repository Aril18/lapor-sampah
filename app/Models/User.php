<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    protected $attributes = ['is_admin' => false, 'preferred_locale' => 'id'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }

    public function collectionStaff(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CollectionStaff::class);
    }

    public function isStaff(): bool
    {
        return ! $this->is_admin && $this->collectionStaff !== null;
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path
            ? route('settings.avatar', ['v' => substr(hash('sha256', $this->avatar_path), 0, 16)])
            : null;
    }

    public function profileVersion(): string
    {
        return hash('sha256', json_encode([$this->only([
            'id', 'name', 'email', 'bio', 'avatar_path', 'preferred_locale', 'is_admin',
        ]), 'staff' => $this->isStaff(), 'active' => $this->collectionStaff?->active]));
    }
}
