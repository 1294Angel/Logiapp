<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view users'), 403);

        $query = $request->boolean('archived')
            ? User::onlyTrashed()->with('group', 'roles')
            : User::with('group', 'roles');

        if ($request->filled('group')) {
            $query->where('group_id', $request->group);
        }
        if ($request->filled('role')) {
            $query->role($request->role);
        }
        if ($request->filled('active')) {
            $query->where('is_active', $request->boolean('active'));
        }
        if ($request->filled('driving')) {
            $query->where('willing_to_drive', $request->boolean('driving'));
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        // Group admins only see their own group
        if (auth()->user()->hasRole('group-admin') && ! auth()->user()->hasRole(['super-admin', 'admin'])) {
            $query->where('group_id', auth()->user()->group_id);
        }

        // Wardens only see users in groups belonging to their region
        if (auth()->user()->isWarden()) {
            $regionGroupIds = Group::where('region_id', auth()->user()->region_id)->pluck('id');
            $query->whereIn('group_id', $regionGroupIds);
        }

        $users = $query->paginate(25)->withQueryString();

        $groups = auth()->user()->isWarden()
            ? Group::where('region_id', auth()->user()->region_id)->orderBy('name')->get()
            : Group::orderBy('name')->get();

        return view('admin.users.index', [
            'users'        => $users,
            'groups'       => $groups,
            'roles'        => Role::orderBy('name')->get(),
            'showArchived' => $request->boolean('archived'),
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create users'), 403);

        return view('admin.users.create', [
            'groups' => Group::where('is_active', true)->orderBy('name')->get(),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $role = $data['role'];
        unset($data['role'], $data['password_confirmation']);

        $data['password'] = Hash::make($data['password']);
        $data['willing_to_drive'] = $request->boolean('willing_to_drive');
        $data['is_active'] = true;

        $user = User::create($data);
        $user->assignRole($role);

        AuditService::log('user.created', $user, [], array_merge($user->toArray(), ['role' => $role]));

        return redirect()->route('admin.users.show', $user)->with('success', "User \"{$user->name}\" created.");
    }

    public function show(User $user)
    {
        abort_unless(auth()->user()->can('view users'), 403);

        $user->load('group', 'roles', 'pickupLocations');
        $canViewBlocked = auth()->user()->hasRole(['super-admin', 'admin']);
        $blockedPassengers = $canViewBlocked ? $user->blockedPassengers()->with('passenger')->get() : null;
        $recentAuditLogs = AuditLog::where('user_id', $user->id)->latest('created_at')->take(10)->get();

        return view('admin.users.show', compact('user', 'blockedPassengers', 'recentAuditLogs', 'canViewBlocked'));
    }

    public function edit(User $user)
    {
        abort_unless(
            auth()->user()->can('edit users') || (auth()->user()->can('edit own group users') && auth()->user()->group_id === $user->group_id),
            403
        );

        return view('admin.users.edit', [
            'user' => $user,
            'groups' => Group::where('is_active', true)->orderBy('name')->get(),
            'roles' => Role::orderBy('name')->get(),
            'currentRole' => $user->roles->first()?->name,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        abort_unless(
            auth()->user()->can('edit users') || (auth()->user()->can('edit own group users') && auth()->user()->group_id === $user->group_id),
            403
        );

        $old = $user->toArray();
        $data = $request->validated();
        $role = $data['role'];
        unset($data['role'], $data['password_confirmation']);

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $data['willing_to_drive'] = $request->boolean('willing_to_drive');
        $data['is_active'] = $request->boolean('is_active', true);

        $user->update($data);
        $user->syncRoles([$role]);

        AuditService::log('user.updated', $user, $old, array_merge($user->fresh()->toArray(), ['role' => $role]));

        return redirect()->route('admin.users.show', $user)->with('success', "User \"{$user->name}\" updated.");
    }

    public function destroy(User $user)
    {
        abort_unless(auth()->user()->can('delete users'), 403);

        $old = $user->toArray();
        $user->update(['is_active' => false]);
        $user->delete();

        AuditService::log('user.deactivated', $user, $old, ['is_active' => false, 'deleted_at' => now()]);

        return redirect()->route('admin.users.index')->with('success', "User \"{$user->name}\" deactivated.");
    }
}
