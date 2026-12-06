<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * All application permissions grouped by concern.
     *
     * @var list<string>
     */
    public const PERMISSIONS = [
        'manage-academic',
        'manage-classes',
        'manage-subjects',
        'manage-users',
        'manage-students',
        'manage-grading',
        'manage-assessments',
        'enter-scores',
        'publish-results',
        'unlock-results',
        'view-results',
        'view-own-results',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions(self::PERMISSIONS);

        $teacher = Role::findOrCreate('teacher', 'web');
        $teacher->syncPermissions(['enter-scores', 'view-results']);

        $student = Role::findOrCreate('student', 'web');
        $student->syncPermissions(['view-own-results']);

        $parent = Role::findOrCreate('parent', 'web');
        $parent->syncPermissions(['view-own-results']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
