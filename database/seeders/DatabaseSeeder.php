<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            TaxonomySeeder::class,
        ]);

        // Sign-in accounts for local development only. Their password is "password",
        // so they must never reach production: use php artisan rokz:create-admin there.
        if (! app()->environment('local')) {
            return;
        }

        // Create Super Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@rokz.local'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $admin->user_type = UserType::ADMIN;
        $admin->status = UserStatus::ACTIVE;
        $admin->save();
        $admin->assignRole('super_admin');

        // Create Test Candidate
        $candidate = User::firstOrCreate(
            ['email' => 'candidate@rokz.local'],
            [
                'name' => 'Jane Candidate',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $candidate->user_type = UserType::CANDIDATE;
        $candidate->status = UserStatus::ACTIVE;
        $candidate->save();
        $candidate->assignRole('candidate');

        // Create Test Employer
        $employer = User::firstOrCreate(
            ['email' => 'employer@rokz.local'],
            [
                'name' => 'John Recruiter',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $employer->user_type = UserType::EMPLOYER;
        $employer->status = UserStatus::ACTIVE;
        $employer->save();
        $employer->assignRole('employer');
    }
}
