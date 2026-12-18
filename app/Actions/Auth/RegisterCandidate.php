<?php

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterCandidate
{
    /**
     * Create a candidate account with its empty profile. Input must already be validated.
     *
     * @param  array{name: string, email: string, password: string}  $input
     */
    public function handle(array $input): User
    {
        $user = DB::transaction(function () use ($input): User {
            $user = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
            ]);
            $user->forceFill([
                'user_type' => UserType::CANDIDATE,
                'status' => UserStatus::ACTIVE,
            ])->save();

            $user->assignRole('candidate');

            // user_id is not fillable; the relation sets it.
            $user->candidateProfile()->create(['is_open_to_work' => true]);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
