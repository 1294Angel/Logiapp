<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\Region;
use App\Models\User;
use App\Services\AuditService;
use App\Support\BlindIndex;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountProvisioningController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('provision accounts'), 403);

        $groups  = Group::with(['reeve', 'groupHead', 'region'])->where('is_active', true)->orderBy('name')->get();
        $regions = Region::with(['warden', 'groups'])->orderBy('name')->get();

        return view('admin.provisioning.index', compact('groups', 'regions'));
    }

    public function generateGroupAccounts()
    {
        abort_unless(auth()->user()->can('provision accounts'), 403);

        $generated = [];
        $groups    = Group::where('is_active', true)->get();

        foreach ($groups as $group) {
            if (! $group->reeve_user_id) {
                $result = $this->createAccount(
                    name:     "{$group->name} Reeve",
                    username: 'reeve.' . $group->slug,
                    role:     'group-admin',
                    groupId:  $group->id,
                );
                $group->update(['reeve_user_id' => $result['user_id']]);
                $generated[] = $result;

                AuditService::logCustom('account.provisioned', null, [
                    'user_id'  => $result['user_id'],
                    'role'     => 'group-admin',
                    'group_id' => $group->id,
                ]);
            }

            if (! $group->group_head_user_id) {
                $result = $this->createAccount(
                    name:     "{$group->name} Group Head",
                    username: 'head.' . $group->slug,
                    role:     'group-head',
                    groupId:  $group->id,
                );
                $group->update(['group_head_user_id' => $result['user_id']]);
                $generated[] = $result;

                AuditService::logCustom('account.provisioned', null, [
                    'user_id'  => $result['user_id'],
                    'role'     => 'group-head',
                    'group_id' => $group->id,
                ]);
            }
        }

        if (empty($generated)) {
            return redirect()->route('admin.provisioning.index')->with('info', 'All group accounts already exist.');
        }

        return redirect()->route('admin.provisioning.index')
            ->with('provisioned', $generated)
            ->with('success', count($generated) . ' account(s) generated.');
    }

    public function generateRegionAccounts()
    {
        abort_unless(auth()->user()->can('provision accounts'), 403);

        $generated = [];
        $regions   = Region::all();

        foreach ($regions as $region) {
            if (! $region->warden_user_id) {
                $result = $this->createAccount(
                    name:     "{$region->name} Warden",
                    username: 'warden.' . $region->slug,
                    role:     'admin',
                    regionId: $region->id,
                );
                $region->update(['warden_user_id' => $result['user_id']]);
                $generated[] = $result;

                AuditService::logCustom('account.provisioned', null, [
                    'user_id'   => $result['user_id'],
                    'role'      => 'admin',
                    'region_id' => $region->id,
                ]);
            }
        }

        if (empty($generated)) {
            return redirect()->route('admin.provisioning.index')->with('info', 'All warden accounts already exist.');
        }

        return redirect()->route('admin.provisioning.index')
            ->with('provisioned', $generated)
            ->with('success', count($generated) . ' warden account(s) generated.');
    }

    public function resetPassword(User $user)
    {
        abort_unless(auth()->user()->can('provision accounts'), 403);

        $password = Str::random(12);

        $user->update([
            'password'             => Hash::make($password),
            'must_change_password' => true,
        ]);

        AuditService::logCustom('account.password_reset', null, [
            'user_id'  => $user->id,
            'username' => $user->username,
        ]);

        return redirect()->route('admin.provisioning.index')
            ->with('reset_user', $user->username)
            ->with('reset_password', $password)
            ->with('success', "Password reset for {$user->name}.");
    }

    private function createAccount(
        string  $name,
        string  $username,
        string  $role,
        ?int    $groupId  = null,
        ?int    $regionId = null,
    ): array {
        $password = Str::random(12);

        // Ensure username is unique by appending a suffix if needed
        $base = $username;
        $i    = 2;
        while (User::where('username_hash', BlindIndex::make($username))->exists()) {
            $username = $base . '-' . $i++;
        }

        $user = User::create([
            'name'                => $name,
            'username'            => $username,
            'email'               => null,
            'password'            => Hash::make($password),
            'group_id'            => $groupId,
            'region_id'           => $regionId,
            'is_active'           => true,
            'willing_to_drive'    => false,
            'must_change_password'=> true,
        ]);

        $user->assignRole($role);

        return [
            'name'     => $name,
            'username' => $username,
            'password' => $password,
            'role'     => $role,
            'user_id'  => $user->id,
        ];
    }
}
