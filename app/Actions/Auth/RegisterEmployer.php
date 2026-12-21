<?php

namespace App\Actions\Auth;

use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterEmployer
{
    /**
     * Create an employer account, its company, and the owner link. Input must already be validated.
     *
     * @param  array{name: string, email: string, phone?: string|null, password: string, company_name: string}  $input
     */
    public function handle(array $input): User
    {
        $user = DB::transaction(function () use ($input): User {
            $phone = ($input['phone'] ?? '') !== '' ? $input['phone'] : null;

            $user = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $phone,
                'password' => Hash::make($input['password']),
            ]);
            $user->forceFill([
                'user_type' => UserType::EMPLOYER,
                'status' => UserStatus::ACTIVE,
            ])->save();

            $user->assignRole('employer');

            $company = new Company([
                'name' => $input['company_name'],
                'slug' => Str::slug($input['company_name']).'-'.Str::lower(Str::random(5)),
                'email' => $input['email'],
                'phone' => $phone,
            ]);
            // Ownership and trust fields are never mass-assigned.
            $company->forceFill([
                'owner_id' => $user->id,
                'trust_tier' => CompanyTrustTier::TIER_0,
                // Open by default: a company can post as soon as its email is verified.
                // Moderators act after the fact (suspend), and flagged jobs still wait for review.
                'status' => CompanyStatus::APPROVED,
            ])->save();

            $user->companies()->attach($company->id, [
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
