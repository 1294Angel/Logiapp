<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Services\AuditService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    private const DEFAULT_ROLES = ['super-admin', 'admin', 'group-admin', 'member'];

    private const PERMISSION_GROUPS = [
        'Shows' => ['view shows', 'create shows', 'edit shows', 'delete shows', 'manage show groups', 'view group signups', 'view all signups'],
        'Groups' => ['view groups', 'create groups', 'edit groups', 'delete groups', 'enrol group in show'],
        'Users' => ['view users', 'create users', 'edit users', 'edit own group users', 'delete users', 'assign roles'],
        'Logistics' => ['view logistics', 'run sort', 'override assignments'],
        'Admin Panel' => ['access admin panel'],
    ];

    private function authorise(): void
    {
        abort_unless(auth()->user()->can('assign roles'), 403);
    }

    public function index()
    {
        $this->authorise();
        $roles = Role::withCount(['permissions', 'users'])->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'defaultRoles' => self::DEFAULT_ROLES,
        ]);
    }

    public function create()
    {
        $this->authorise();

        return view('admin.roles.create', [
            'permissionGroups' => self::PERMISSION_GROUPS,
            'allPermissions' => Permission::pluck('name'),
            'rolePermissions' => collect(),
        ]);
    }

    public function store(StoreRoleRequest $request)
    {
        $this->authorise();

        $role = Role::create([
            'name'              => $request->name,
            'exclude_from_sort' => $request->boolean('exclude_from_sort'),
        ]);
        $permissions = $request->input('permissions', []);
        $role->syncPermissions($permissions);

        AuditService::log('role.created', $role, [], ['name' => $role->name, 'permissions' => $permissions]);

        return redirect()->route('admin.roles.index')->with('success', "Role \"{$role->name}\" created.");
    }

    public function edit(Role $role)
    {
        $this->authorise();

        return view('admin.roles.edit', [
            'role' => $role,
            'permissionGroups' => self::PERMISSION_GROUPS,
            'allPermissions' => Permission::pluck('name'),
            'rolePermissions' => $role->permissions->pluck('name'),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role)
    {
        $this->authorise();

        $oldPermissions = $role->permissions->pluck('name')->toArray();
        $oldName = $role->name;

        // Admins cannot modify super-admin role or grant permissions they don't have
        if (! auth()->user()->hasRole('super-admin')) {
            if ($role->name === 'super-admin') {
                return back()->with('error', 'You cannot modify the super-admin role.');
            }
            $permissions = collect($request->input('permissions', []))
                ->filter(fn ($p) => auth()->user()->can($p))
                ->values()
                ->toArray();
        } else {
            $permissions = $request->input('permissions', []);
        }

        $role->update([
            'name'              => $request->name,
            'exclude_from_sort' => $request->boolean('exclude_from_sort'),
        ]);
        $role->syncPermissions($permissions);

        AuditService::log('role.updated', $role,
            ['name' => $oldName, 'permissions' => $oldPermissions],
            ['name' => $role->name, 'permissions' => $permissions]
        );

        return redirect()->route('admin.roles.index')->with('success', "Role \"{$role->name}\" updated.");
    }

    public function destroy(Role $role)
    {
        $this->authorise();

        if (in_array($role->name, self::DEFAULT_ROLES)) {
            return back()->with('error', 'Default roles cannot be deleted.');
        }

        $userCount = $role->users()->count();
        if ($userCount > 0) {
            return back()->with('error', "Cannot delete role \"{$role->name}\" — {$userCount} user(s) are assigned to it.");
        }

        AuditService::log('role.deleted', $role, ['name' => $role->name], []);
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', "Role \"{$role->name}\" deleted.");
    }
}
