<?php

namespace App\Actions\Admin;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class CreateAdmin
{
    public const ROLES = ['super_admin', 'moderator'];

    public function handle(string $name, string $email, string $password, string $role): User
    {
        if (! in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException("Unknown admin role [{$role}].");
        }

        return DB::transaction(function () use ($name, $email, $password, $role): User {
            $user = new User([
                'name' => $name,
                'email' => mb_strtolower(trim($email)),
                'password' => Hash::make($password),
            ]);
            $user->forceFill([
                'user_type' => UserType::ADMIN,
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => now(),
            ])->save();

            $user->assignRole($role);

            return $user;
        });
    }
}
