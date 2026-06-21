<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\Region;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RegionController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('manage regions'), 403);

        $regions = Region::with(['warden', 'groups'])->orderBy('name')->get();

        return view('admin.regions.index', compact('regions'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('manage regions'), 403);

        $unassignedGroups = Group::whereNull('region_id')->where('is_active', true)->orderBy('name')->get();

        return view('admin.regions.create', compact('unassignedGroups'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('manage regions'), 403);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $data['slug'] = Str::slug($data['name']);

        $region = Region::create($data);

        if ($request->filled('group_ids')) {
            Group::whereIn('id', $request->group_ids)->update(['region_id' => $region->id]);
        }

        AuditService::logCreated($region);

        return redirect()->route('admin.regions.index')->with('success', "Region \"{$region->name}\" created.");
    }

    public function edit(Region $region)
    {
        abort_unless(auth()->user()->can('manage regions'), 403);

        $region->load(['warden', 'groups']);
        $unassignedGroups = Group::whereNull('region_id')->where('is_active', true)->orderBy('name')->get();

        return view('admin.regions.edit', compact('region', 'unassignedGroups'));
    }

    public function update(Request $request, Region $region)
    {
        abort_unless(auth()->user()->can('manage regions'), 403);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $region->toArray();
        $region->update($data);

        // Sync groups: remove groups that were un-checked, add newly checked ones
        $selectedGroupIds = $request->input('group_ids', []);

        // Remove region from groups no longer in this region
        Group::where('region_id', $region->id)
            ->whereNotIn('id', $selectedGroupIds)
            ->update(['region_id' => null]);

        // Assign selected groups to this region
        if (!empty($selectedGroupIds)) {
            Group::whereIn('id', $selectedGroupIds)->update(['region_id' => $region->id]);
        }

        AuditService::logUpdated($region, $old, $region->fresh()->toArray());

        return redirect()->route('admin.regions.index')->with('success', "Region \"{$region->name}\" updated.");
    }

    public function destroy(Region $region)
    {
        abort_unless(auth()->user()->can('manage regions'), 403);

        // Unlink groups from this region before deleting
        Group::where('region_id', $region->id)->update(['region_id' => null]);

        AuditService::logDeleted($region);

        $region->delete();

        return redirect()->route('admin.regions.index')->with('success', "Region \"{$region->name}\" deleted.");
    }
}
