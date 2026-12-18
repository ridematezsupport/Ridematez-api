<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users_information_table';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'first_name',
        'last_name',
        'phone',
        'email',
        'otp',
        'otp_expires_at',
        'is_verified',
        'phone_verified_at',
    ];

    protected $hidden = [
        'otp',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'otp_expires_at' => 'datetime',
            'is_verified' => 'boolean',
            'phone_verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->id)) {
                $user->id = static::generateUniqueId();
            }
        });
    }

    public static function generateUniqueId(): string
    {
        do {
            $id = (string) random_int(1000000000, 9999999999);
        } while (static::query()->whereKey($id)->exists());

        return $id;
    }
}
