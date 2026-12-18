<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            'access_admin',
            'manage_users',
            'manage_jobs',
            'approve_jobs',
            'manage_companies',
            'verify_companies',
            'manage_taxonomies',
            'view_analytics',
            'post_jobs',
            'view_applicants',
            'apply_jobs',
            'manage_cv',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Create Roles
        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $superAdmin->givePermissionTo(Permission::all());

        $moderator = Role::findOrCreate('moderator', 'web');
        $moderator->givePermissionTo([
            'access_admin',
            'manage_jobs',
            'approve_jobs',
            'manage_companies',
            'verify_companies',
            'manage_taxonomies',
            'view_analytics',
        ]);

        $employer = Role::findOrCreate('employer', 'web');
        $employer->givePermissionTo([
            'post_jobs',
            'view_applicants',
        ]);

        $candidate = Role::findOrCreate('candidate', 'web');
        $candidate->givePermissionTo([
            'apply_jobs',
            'manage_cv',
        ]);
    }
}
