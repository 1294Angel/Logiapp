@extends('layouts.admin')
@section('title', 'Account Provisioning')

@section('content')
<div class="space-y-6">

    <div>
        <h2 class="text-xl font-semibold text-gray-900">Account Provisioning</h2>
        <p class="text-sm text-gray-500 mt-0.5">Generate login accounts for Reeves, Group Heads, and Regional Wardens. Accounts are created with a one-time password shown here — give the credentials to the person directly.</p>
    </div>

    {{-- Generated credentials result --}}
    @if(session('provisioned'))
    <div class="bg-green-50 border border-green-200 rounded-lg p-5">
        <div class="font-semibold text-green-800 mb-3">Accounts Generated — Save these credentials now</div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-green-700 uppercase">
                        <th class="pb-2 pr-6">Name</th>
                        <th class="pb-2 pr-6">Username</th>
                        <th class="pb-2 pr-6">Role</th>
                        <th class="pb-2">Temporary Password</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-green-100">
                    @foreach(session('provisioned') as $item)
                    <tr>
                        <td class="py-2 pr-6 font-medium text-gray-800">{{ $item['name'] }}</td>
                        <td class="py-2 pr-6 font-mono text-gray-700">{{ $item['username'] }}</td>
                        <td class="py-2 pr-6">
                            <span class="text-xs bg-gray-100 px-2 py-0.5 rounded text-gray-600">{{ $item['role'] }}</span>
                        </td>
                        <td class="py-2 font-mono text-red-700 font-semibold tracking-wide">{{ $item['password'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-xs text-green-700 mt-3">These passwords will not be shown again. Ask each person to change their password after first login.</p>
    </div>
    @endif

    @if(session('info'))
    <div class="bg-blue-50 border border-blue-200 rounded px-4 py-3 text-blue-800 text-sm">
        {{ session('info') }}
    </div>
    @endif

    {{-- Group Accounts --}}
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="font-semibold text-gray-900">Group Accounts</h3>
                <p class="text-xs text-gray-500 mt-0.5">Each group needs a Reeve (logistics manager) and Group Head (read-only oversight).</p>
            </div>
            <form method="POST" action="{{ route('admin.provisioning.generate-groups') }}">
                @csrf
                <button type="submit"
                        onclick="return confirm('Generate Reeve and Group Head accounts for all groups that are missing them?')"
                        class="px-4 py-2 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700 transition">
                    Generate All Missing
                </button>
            </form>
        </div>

        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Group</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Region</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reeve</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Group Head</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($groups as $group)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-medium text-gray-900">{{ $group->name }}</td>
                    <td class="px-5 py-3 text-gray-500">
                        {{ $group->region?->name ?? '—' }}
                    </td>
                    <td class="px-5 py-3">
                        @if($group->reeve)
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-green-400 flex-shrink-0"></span>
                            <span class="text-gray-800">{{ $group->reeve->name }}</span>
                            <span class="font-mono text-xs text-gray-400">{{ $group->reeve->username }}</span>
                        </div>
                        @else
                        <span class="flex items-center gap-2 text-amber-600">
                            <span class="w-2 h-2 rounded-full bg-amber-400 flex-shrink-0"></span>
                            Not generated
                        </span>
                        @endif
                    </td>
                    <td class="px-5 py-3">
                        @if($group->groupHead)
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-green-400 flex-shrink-0"></span>
                            <span class="text-gray-800">{{ $group->groupHead->name }}</span>
                            <span class="font-mono text-xs text-gray-400">{{ $group->groupHead->username }}</span>
                        </div>
                        @else
                        <span class="flex items-center gap-2 text-amber-600">
                            <span class="w-2 h-2 rounded-full bg-amber-400 flex-shrink-0"></span>
                            Not generated
                        </span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="px-5 py-8 text-center text-gray-400">No active groups found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Reset password result (super-admin only, shown once) --}}
    @if(session('reset_password'))
    <div class="bg-amber-50 border border-amber-300 rounded-lg p-5">
        <div class="font-semibold text-amber-800 mb-2">Password Reset — Save this now</div>
        <table class="text-sm">
            <tr>
                <td class="pr-6 text-gray-600">Username</td>
                <td class="font-mono font-semibold text-gray-900">{{ session('reset_user') }}</td>
            </tr>
            <tr>
                <td class="pr-6 text-gray-600 pt-1">New Password</td>
                <td class="font-mono font-bold text-red-700 tracking-wide pt-1">{{ session('reset_password') }}</td>
            </tr>
        </table>
        <p class="text-xs text-amber-700 mt-2">This password will not be shown again. The account will require a password change on next login.</p>
    </div>
    @endif

    {{-- Region / Warden Accounts --}}
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="font-semibold text-gray-900">Regional Warden Accounts</h3>
                <p class="text-xs text-gray-500 mt-0.5">Each region needs a Warden account (regional admin scoped to their region).</p>
            </div>
            <form method="POST" action="{{ route('admin.provisioning.generate-regions') }}">
                @csrf
                <button type="submit"
                        onclick="return confirm('Generate Warden accounts for all regions that are missing one?')"
                        class="px-4 py-2 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700 transition">
                    Generate All Missing
                </button>
            </form>
        </div>

        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Region</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Groups</th>
                    <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Warden</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($regions as $region)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-medium text-gray-900">{{ $region->name }}</td>
                    <td class="px-5 py-3 text-gray-500">{{ $region->groups->count() }}</td>
                    <td class="px-5 py-3">
                        @if($region->warden)
                        <div class="flex items-center gap-3 flex-wrap">
                            <span class="w-2 h-2 rounded-full bg-green-400 flex-shrink-0"></span>
                            <span class="text-gray-800">{{ $region->warden->name }}</span>
                            <span class="font-mono text-xs text-gray-400">{{ $region->warden->username }}</span>
                            @can('provision accounts')
                            <form method="POST" action="{{ route('admin.provisioning.reset-password', $region->warden) }}"
                                  onsubmit="return confirm('Reset password for {{ addslashes($region->warden->name) }}? A new temporary password will be shown once.')">
                                @csrf
                                <button type="submit"
                                        class="text-xs px-2.5 py-1 border border-amber-300 text-amber-700 rounded hover:bg-amber-50 transition">
                                    Reset Password
                                </button>
                            </form>
                            @endcan
                        </div>
                        @else
                        <span class="flex items-center gap-2 text-amber-600">
                            <span class="w-2 h-2 rounded-full bg-amber-400 flex-shrink-0"></span>
                            Not generated
                        </span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="px-5 py-8 text-center text-gray-400">
                        No regions yet. <a href="{{ route('admin.regions.create') }}" class="text-indigo-600 hover:underline">Create a region first</a>.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
