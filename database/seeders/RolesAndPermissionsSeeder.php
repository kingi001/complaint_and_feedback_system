<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\{Permission, Role};

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cached permissions
        app()[PermissionRegistrar::class]
            ->forgetCachedPermissions();

        // 1. Define all system permissions
        $permissions = [

            // Dashboard
            'dashboard.view',

            // Complaints
            'complaints.view',
            'complaints.create',
            'complaints.edit',
            'complaints.delete',
            'complaints.assign',
            'complaints.respond',
            'complaints.update-status',
            'complaints.view-all',

            // Feedback
            'feedback.view',
            'feedback.create',
            'feedback.edit',
            'feedback.delete',
            'feedback.view-all',

            // Users
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'users.assign-roles',

            // Roles and Permissions
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
            'permissions.view',
            'permissions.assign',

            // Reports
            'reports.view',
            'reports.generate',
            'reports.export',

            // Settings
            'settings.view',
            'settings.manage',
        ];

        // 2. Create permissions if they don't exist
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // 3. Define roles and their permissions
        $roles = [

            'super-admin' => $permissions,

            'administrator' => [
                'dashboard.view',
                'complaints.view',
                'complaints.create',
                'complaints.edit',
                'complaints.delete',
                'complaints.assign',
                'complaints.respond',
                'complaints.update-status',
                'complaints.view-all',
                'feedback.view',
                'feedback.create',
                'feedback.edit',
                'feedback.delete',
                'feedback.view-all',
                'users.view',
                'users.create',
                'users.edit',
                'users.delete',
                'users.assign-roles',
                'roles.view',
                'roles.create',
                'roles.edit',
                'permissions.view',
                'permissions.assign',
                'reports.view',
                'reports.generate',
                'reports.export',
                'settings.view',
                'settings.manage',
            ],

            'ict-officer' => [
                'dashboard.view',
                'complaints.view',
                'feedback.view',
                'users.view',
                'roles.view',
                'permissions.view',
                'reports.view',
                'reports.generate',
                'reports.export',
                'settings.view',
                'settings.manage',
            ],

            'complaints-officer' => [
                'dashboard.view',
                'complaints.view',
                'complaints.create',
                'complaints.edit',
                'complaints.assign',
                'complaints.respond',
                'complaints.update-status',
                'complaints.view-all',
                'feedback.view',
                'feedback.view-all',
                'reports.view',
                'reports.generate',
            ],

            'department-officer' => [
                'dashboard.view',
                'complaints.view',
                'complaints.respond',
                'complaints.update-status',
                'feedback.view',
            ],

            'management' => [
                'dashboard.view',
                'complaints.view',
                'complaints.view-all',
                'feedback.view',
                'feedback.view-all',
                'reports.view',
                'reports.generate',
                'reports.export',
            ],
        ];

        // 4. Create roles and synchronize permissions
        foreach ($roles as $roleName => $rolePermissions) {

            $role = Role::findOrCreate($roleName, 'web');

            $role->syncPermissions($rolePermissions);
        }

        // 5. Clear permission cache again
        app()[PermissionRegistrar::class]
            ->forgetCachedPermissions();
    }
}
