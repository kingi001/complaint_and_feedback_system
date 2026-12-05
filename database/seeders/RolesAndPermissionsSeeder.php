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
            'complaints.inspect',
            'complaints.update-status',
            'complaints.view-all',

            // Feedback
            'feedback.view',
            'feedback.inspect',
            'feedback.update-status',
            'feedback.view-all',

            //Departments
            'department.view',
            'department.create',
            'department.edit',
            'department.deactivate',
            'department.delete',

            // Users
            'users.view',
            'users.create',
            'users.edit',
            'users.assigndepartment',
            'users.assign-roles',
            'users.deactivate',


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
                'complaints.view',
                'complaints.inspect',
                'complaints.update-status',
                'complaints.view-all',
                'feedback.view',
                'feedback.inspect',
                'feedback.update-status',
                'feedback.view-all',
                'department.view',
                'department.create',
                'department.edit',
                'department.deactivate',
                'department.delete',
                'users.view',
                'users.create',
                'users.edit',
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
              
            ],

            'complaints-officer' => [
                'dashboard.view',
                'complaints.view',
                'complaints.update-status',
                'complaints.view-all',
                'feedback.view',
                'feedback.update-status',
                'feedback.view-all',
            ],

            'department-officer' => [
                'dashboard.view',
                'complaints.view',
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
