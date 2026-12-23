<?php

namespace App\Actions\Account;

use App\Models\User;

/** Input must already be validated. */
class UpdateAccountDetails
{
    public function handle(User $user, string $name, string $timezone): void
    {
        $user->update(['name' => trim($name), 'timezone' => $timezone]);
    }
}
