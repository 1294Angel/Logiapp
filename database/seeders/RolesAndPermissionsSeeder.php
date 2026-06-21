<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view shows',
            'create shows',
            'edit shows',
            'delete shows',
            'manage show groups',
            'view group signups',
            'view all signups',
            'view groups',
            'create groups',
            'edit groups',
            'delete groups',
            'enrol group in show',
            'view users',
            'create users',
            'edit users',
            'edit own group users',
            'delete users',
            'assign roles',
            'view logistics',
            'run sort',
            'override assignments',
            'access admin panel',
            'manage regions',
            'provision accounts',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super-admin']);
        $admin      = Role::firstOrCreate(['name' => 'admin']);
        $groupAdmin = Role::firstOrCreate(['name' => 'group-admin']);
        $groupHead  = Role::firstOrCreate(['name' => 'group-head']);
        $member     = Role::firstOrCreate(['name' => 'member']);

        // These roles are excluded from the sort engine
        foreach ([$superAdmin, $admin, $groupAdmin, $groupHead] as $role) {
            $role->update(['exclude_from_sort' => true]);
        }

        $superAdmin->givePermissionTo(Permission::all());

        // admin = Regional Warden — scoped to their region by region_id on user
        $admin->givePermissionTo([
            'view shows', 'create shows', 'edit shows', 'manage show groups', 'view all signups',
            'view groups', 'create groups', 'edit groups', 'enrol group in show',
            'view users', 'create users', 'edit users', 'delete users',
            'view logistics', 'run sort', 'override assignments',
            'access admin panel',
        ]);

        // group-admin = Reeve — scoped to their group by group_id on user
        $groupAdmin->givePermissionTo([
            'view shows', 'view group signups',
            'view groups', 'enrol group in show',
            'view users', 'edit own group users',
            'view logistics', 'override assignments',
            'access admin panel',
        ]);

        // group-head = Group Head — read-only view of their group
        $groupHead->givePermissionTo([
            'view shows', 'view group signups',
            'view groups', 'view users',
            'access admin panel',
        ]);

        $member->givePermissionTo([
            'view shows',
            'view groups',
        ]);
    }
}
