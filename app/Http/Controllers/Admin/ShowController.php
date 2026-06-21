<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreShowRequest;
use App\Http\Requests\Admin\UpdateShowRequest;
use App\Jobs\RunShowSortJob;
use App\Models\CarAssignment;
use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShowController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view shows'), 403);

        $query = Show::withCount(['groups', 'showGroups' => fn ($q) => $q->whereNotNull('enrolled_at')])
            ->with('groups');

        if ($request->boolean('archived')) {
            $query->withTrashed()->whereNotNull('deleted_at');
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'active'   => $query->where('is_active', true),
                'inactive' => $query->where('is_active', false),
                default    => null,
            };
        }

        if ($request->filled('from')) {
            $query->where('start_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->where('start_date', '<=', $request->to);
        }

        if ($request->filled('group')) {
            $query->whereHas('groups', fn ($q) => $q->where('groups.id', $request->group));
        }

        // Group admins only see shows applicable to their group
        if (auth()->user()->hasRole('group-admin')) {
            $query->whereHas('groups', fn ($q) => $q->where('groups.id', auth()->user()->group_id));
        }

        // Wardens only see shows involving groups in their region
        if (auth()->user()->isWarden()) {
            $query->whereHas('groups', fn ($q) => $q->where('groups.region_id', auth()->user()->region_id));
        }

        $shows = $query->orderBy('start_date')->paginate(15)->withQueryString();

        $groups = auth()->user()->isWarden()
            ? Group::where('region_id', auth()->user()->region_id)->orderBy('name')->get()
            : Group::orderBy('name')->get();

        return view('admin.shows.index', compact('shows', 'groups'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('create shows'), 403);

        $groups = Group::where('is_active', true)->orderBy('name')->get();

        return view('admin.shows.create', compact('groups'));
    }

    public function store(StoreShowRequest $request)
    {
        abort_unless(auth()->user()->can('create shows'), 403);

        $data = $request->validated();
        $data['slug'] = Str::slug($data['name']);
        $data['auto_enrol_groups'] = $request->boolean('auto_enrol_groups');
        $data['is_active'] = $request->boolean('is_active');

        $applicableGroups = $data['applicable_groups'] ?? [];
        unset($data['applicable_groups']);

        $show = Show::create($data);

        if (! empty($applicableGroups)) {
            $pivotData = [];
            foreach ($applicableGroups as $groupId) {
                $pivotData[$groupId] = $show->auto_enrol_groups
                    ? ['enrolled_at' => now(), 'enrolled_by' => auth()->id()]
                    : ['enrolled_at' => null, 'enrolled_by' => null];
            }
            $show->groups()->sync($pivotData);
        }

        AuditService::log('show.created', $show, [], ['name' => $show->name]);

        return redirect()->route('admin.shows.show', $show)->with('success', "Show \"{$show->name}\" created.");
    }

    public function show(Show $show)
    {
        abort_unless(auth()->user()->can('view shows'), 403);

        $show->load(['groups', 'showGroups.group', 'showGroups.enrolledBy']);

        // Group admins can only view shows applicable to their group
        if (auth()->user()->hasRole('group-admin')) {
            abort_unless(
                $show->groups->contains('id', auth()->user()->group_id),
                403
            );
        }

        $signups = collect();
        $signupGroups = collect();

        if (auth()->user()->can('view all signups')) {
            $signups = $show->signups()
                ->with(['user.group'])
                ->where('status', '!=', 'cancelled')
                ->orderBy('role')
                ->get()
                ->groupBy(fn ($s) => $s->user->group?->name ?? 'No Group');

            $signupGroups = $signups->map(fn ($group) => [
                'drivers'    => $group->where('role', 'driver')->count(),
                'passengers' => $group->where('role', 'passenger')->count(),
                'total'      => $group->count(),
            ]);
        } elseif (auth()->user()->can('view group signups')) {
            $groupSignups = $show->signups()
                ->with(['user'])
                ->whereHas('user', fn ($q) => $q->where('group_id', auth()->user()->group_id))
                ->where('status', '!=', 'cancelled')
                ->orderBy('role')
                ->get();

            $signups = $groupSignups->isNotEmpty()
                ? collect([auth()->user()->group?->name ?? 'Your Group' => $groupSignups])
                : collect();

            $signupGroups = $signups->map(fn ($group) => [
                'drivers'    => $group->where('role', 'driver')->count(),
                'passengers' => $group->where('role', 'passenger')->count(),
                'total'      => $group->count(),
            ]);
        }

        // Sort status per enrolled group
        $sortStatus = [];
        if (auth()->user()->can('run sort') || auth()->user()->can('view all signups')) {
            $enrolledGroupIds = $show->showGroups()->whereNotNull('enrolled_at')->pluck('group_id');
            $enrolledGroups = Group::whereIn('id', $enrolledGroupIds)->get();

            foreach ($enrolledGroups as $group) {
                $driverSignupIds = $show->signups()
                    ->where('role', 'driver')
                    ->whereHas('user', fn ($q) => $q->where('group_id', $group->id))
                    ->pluck('id');

                $latestAssignment = CarAssignment::whereIn('driver_signup_id', $driverSignupIds)
                    ->orderByDesc('sort_run_at')
                    ->first();

                $assignedCount = CarAssignment::whereIn('driver_signup_id', $driverSignupIds)->count();
                $totalPassengers = $show->signups()
                    ->where('status', 'confirmed')
                    ->where('role', 'passenger')
                    ->whereHas('user', fn ($q) => $q->where('group_id', $group->id))
                    ->count();

                $sortStatus[$group->id] = [
                    'group'          => $group,
                    'ran_at'         => $latestAssignment?->sort_run_at,
                    'assigned'       => $assignedCount,
                    'unassigned'     => max(0, $totalPassengers - $assignedCount),
                    'total_passengers'=> $totalPassengers,
                ];
            }
        }

        // Accommodation summary per enrolled group (visible to admins with view logistics)
        $accommodationByGroup = [];
        if (auth()->user()->can('view logistics') || auth()->user()->can('view all signups')) {
            $enrolledGroupIds = $show->showGroups()->whereNotNull('enrolled_at')->pluck('group_id');
            $accommodationGroups = Group::whereIn('id', $enrolledGroupIds)->get();

            foreach ($accommodationGroups as $group) {
                $groupSignups = $show->signups()
                    ->where('status', '!=', 'cancelled')
                    ->whereHas('user', fn ($q) => $q->where('group_id', $group->id))
                    ->where(fn ($q) => $q->where('needs_tent_space', true)->orWhere('tent_spaces_available', '>', 0))
                    ->with('user')
                    ->get();

                $needCount   = $groupSignups->where('needs_tent_space', true)->count();
                $offeredSum  = $groupSignups->sum('tent_spaces_available');
                $net         = $offeredSum - $needCount;

                $accommodationByGroup[$group->id] = [
                    'group'      => $group,
                    'need_count' => $needCount,
                    'offered'    => $offeredSum,
                    'net'        => $net,
                    'signups'    => $groupSignups,
                ];
            }
        }

        return view('admin.shows.show', compact('show', 'signups', 'signupGroups', 'sortStatus', 'accommodationByGroup'));
    }

    public function runSort(Show $show)
    {
        abort_unless(auth()->user()->can('run sort'), 403);

        RunShowSortJob::dispatch($show);

        AuditService::log('sort.dispatched', null, [
            'show_id'     => $show->id,
            'show_name'   => $show->name,
            'dispatched_by' => auth()->id(),
        ]);

        return back()->with('success', 'Sort job dispatched — results will appear in the logistics view shortly.');
    }

    public function edit(Show $show)
    {
        abort_unless(auth()->user()->can('edit shows'), 403);

        $groups = Group::where('is_active', true)->orderBy('name')->get();
        $selectedGroups = $show->groups->pluck('id')->toArray();

        return view('admin.shows.edit', compact('show', 'groups', 'selectedGroups'));
    }

    public function update(UpdateShowRequest $request, Show $show)
    {
        abort_unless(auth()->user()->can('edit shows'), 403);

        $old = $show->toArray();
        $data = $request->validated();
        $data['auto_enrol_groups'] = $request->boolean('auto_enrol_groups');
        $data['is_active'] = $request->boolean('is_active');

        $applicableGroups = $data['applicable_groups'] ?? [];
        unset($data['applicable_groups']);

        $show->update($data);

        $pivotData = [];
        foreach ($applicableGroups as $groupId) {
            $existing = $show->showGroups->firstWhere('group_id', $groupId);
            if ($existing && $existing->enrolled_at) {
                $pivotData[$groupId] = ['enrolled_at' => $existing->enrolled_at, 'enrolled_by' => $existing->enrolled_by];
            } else {
                $pivotData[$groupId] = $show->auto_enrol_groups
                    ? ['enrolled_at' => now(), 'enrolled_by' => auth()->id()]
                    : ['enrolled_at' => null, 'enrolled_by' => null];
            }
        }
        $show->groups()->sync($pivotData);
        $show->load('showGroups');

        AuditService::log('show.updated', $show, $old, $show->fresh()->toArray());

        return redirect()->route('admin.shows.show', $show)->with('success', "Show \"{$show->name}\" updated.");
    }

    public function destroy(Show $show)
    {
        abort_unless(auth()->user()->can('delete shows'), 403);

        if ($show->signups()->where('status', 'confirmed')->exists()) {
            return back()->with('error', 'This show has confirmed signups and cannot be archived. Deactivate it instead.');
        }

        AuditService::log('show.archived', $show, ['name' => $show->name], []);
        $show->delete();

        return redirect()->route('admin.shows.index')->with('success', "Show \"{$show->name}\" archived.");
    }

    public function attachGroup(Request $request, Show $show)
    {
        abort_unless(auth()->user()->can('manage show groups'), 403);

        $request->validate(['group_id' => ['required', 'exists:groups,id']]);

        $show->groups()->syncWithoutDetaching([$request->group_id => ['enrolled_at' => null, 'enrolled_by' => null]]);

        AuditService::log('show.group_attached', $show, [], ['group_id' => $request->group_id]);

        return back()->with('success', 'Group added to applicable list.');
    }

    public function detachGroup(Show $show, Group $group)
    {
        abort_unless(auth()->user()->can('manage show groups'), 403);

        $show->groups()->detach($group->id);

        AuditService::log('show.group_detached', $show, ['group_id' => $group->id], []);

        return back()->with('success', 'Group removed from applicable list.');
    }

    public function enrolGroup(Show $show, Group $group)
    {
        abort_unless(auth()->user()->can('enrol group in show'), 403);

        if (auth()->user()->hasRole('group-admin')) {
            abort_unless(auth()->user()->group_id === $group->id, 403);
        }

        $show->groups()->syncWithoutDetaching([
            $group->id => ['enrolled_at' => now(), 'enrolled_by' => auth()->id()],
        ]);

        AuditService::log('show.group_enrolled', $show, [], ['group_id' => $group->id, 'enrolled_by' => auth()->id()]);

        return back()->with('success', "{$group->name} enrolled in {$show->name}.");
    }
}
