<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGroupRequest;
use App\Http\Requests\Admin\UpdateGroupRequest;
use App\Models\Group;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view groups'), 403);

        $query = $request->boolean('archived')
            ? Group::onlyTrashed()
            : Group::query();

        // Wardens only see groups in their region
        if (auth()->user()->isWarden()) {
            $query->where('region_id', auth()->user()->region_id);
        }

        $groups = $query->withCount([
            'members',
            'members as group_admins_count' => fn ($q) => $q->role('group-admin'),
        ])->with('region')->get();

        return view('admin.groups.index', [
            'groups' => $groups,
            'showArchived' => $request->boolean('archived'),
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create groups'), 403);

        return view('admin.groups.create');
    }

    public function store(StoreGroupRequest $request)
    {
        $group = Group::create($request->validated());

        AuditService::log('group.created', $group, [], $group->toArray());

        return redirect()->route('admin.groups.index')->with('success', "Group \"{$group->name}\" created.");
    }

    public function edit(Group $group)
    {
        abort_unless(auth()->user()->can('edit groups'), 403);

        $groupAdmins = User::where('group_id', $group->id)->role('group-admin')->get();

        return view('admin.groups.edit', [
            'group' => $group,
            'groupAdmins' => $groupAdmins,
        ]);
    }

    public function update(UpdateGroupRequest $request, Group $group)
    {
        $old = $group->toArray();
        $group->update($request->validated());

        AuditService::log('group.updated', $group, $old, $group->fresh()->toArray());

        return redirect()->route('admin.groups.index')->with('success', "Group \"{$group->name}\" updated.");
    }

    public function destroy(Request $request, Group $group)
    {
        abort_unless(auth()->user()->can('delete groups'), 403);

        $activeCount = $group->members()->count();

        if ($activeCount > 0 && ! $request->boolean('confirmed')) {
            return back()->with('warning', "This group has {$activeCount} active member(s). Archiving it will hide them from logistics.")
                ->with('confirm_delete_group', $group->id);
        }

        AuditService::log('group.archived', $group, $group->toArray(), []);
        $group->delete();

        return redirect()->route('admin.groups.index')->with('success', "Group \"{$group->name}\" archived.");
    }

    public function restore(int $id)
    {
        abort_unless(auth()->user()->can('create groups'), 403);

        $group = Group::onlyTrashed()->findOrFail($id);
        $group->restore();

        AuditService::log('group.restored', $group, [], $group->toArray());

        return redirect()->route('admin.groups.index')->with('success', "Group \"{$group->name}\" restored.");
    }
}
