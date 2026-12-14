<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'lastname', 'email', 'password', 'photo', 'phone', 'access_permissions'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'access_permissions' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $user) {
            if (self::query()->where('is_admin', true)->doesntExist()) {
                $user->forceFill(['is_admin' => true])->save();
            }
        });
    }

    public function canAccessModule(string $module): bool
    {
        return $this->is_admin || in_array($module, $this->access_permissions ?? [], true);
    }
}
