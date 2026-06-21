@extends('layouts.admin')
@section('title', $user->name)

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-sm text-gray-500">
            <a href="{{ route('admin.users.index') }}" class="hover:text-gray-700">Users</a>
            <span>/</span>
            <span class="text-gray-900">{{ $user->name }}</span>
        </div>
        <div class="flex items-center gap-3">
            @can('update', $user)
            <a href="{{ route('admin.users.edit', $user) }}" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded hover:bg-indigo-700 transition">Edit</a>
            @endcan
            @can('delete', $user)
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                  onsubmit="return confirm('Deactivate {{ $user->name }}? They will be soft-deleted and cannot log in.')">
                @csrf @method('DELETE')
                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded hover:bg-red-700 transition">Deactivate</button>
            </form>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-3 gap-6">

        {{-- Profile --}}
        <div class="col-span-2 space-y-4">
            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">Profile</h3>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-gray-500">Name</dt><dd class="text-gray-900 font-medium">{{ $user->name }}</dd></div>
                    <div><dt class="text-gray-500">Email</dt><dd class="text-gray-900">{{ $user->email }}</dd></div>
                    <div><dt class="text-gray-500">Group</dt><dd class="text-gray-900">{{ $user->group?->name ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Role(s)</dt><dd class="text-gray-900">{{ $user->roles->pluck('name')->join(', ') }}</dd></div>
                    <div><dt class="text-gray-500">Status</dt><dd>{{ $user->is_active ? '<span class="text-green-600 font-medium">Active</span>' : '<span class="text-red-500">Inactive</span>' }}</dd></div>
                    <div><dt class="text-gray-500">Willing to Drive</dt><dd class="text-gray-900">{{ $user->willing_to_drive ? 'Yes' : 'No' }}</dd></div>
                    @if($user->willing_to_drive)
                    <div><dt class="text-gray-500">Car Seats</dt><dd class="text-gray-900">{{ $user->car_seats ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">MPG</dt><dd class="text-gray-900">{{ $user->mpg ?? '—' }}</dd></div>
                    @endif
                </dl>
            </div>

            @if($user->pickupLocations->count())
            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Pickup Locations</h3>
                <div class="space-y-2">
                    @foreach($user->pickupLocations as $loc)
                    <div class="flex items-start gap-3 py-2 border-b border-gray-50 last:border-0">
                        <div class="flex-1">
                            <div class="text-sm font-medium text-gray-900">{{ $loc->label }} @if($loc->is_default)<span class="text-xs bg-indigo-100 text-indigo-700 px-1.5 py-0.5 rounded ml-1">Default</span>@endif</div>
                            <div class="text-xs text-gray-500">{{ $loc->address }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($canViewBlocked && $blockedPassengers?->count())
            <div class="bg-white rounded-lg border border-red-100 p-6">
                <h3 class="text-sm font-semibold text-red-700 mb-3">Blocked Passengers <span class="text-xs font-normal text-gray-400">(admin only — never shown to members)</span></h3>
                <div class="space-y-1">
                    @foreach($blockedPassengers as $block)
                    <div class="text-sm text-gray-700 py-1">{{ $block->passenger->name }} — {{ $block->passenger->email }}</div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Audit log sidebar --}}
        @can('assign roles')
        <div class="bg-white rounded-lg border border-gray-200 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Recent Activity</h3>
            <div class="space-y-3">
                @forelse($recentAuditLogs as $log)
                <div class="text-xs">
                    <div class="font-mono bg-gray-100 inline-block px-1.5 py-0.5 rounded text-gray-600 mb-0.5">{{ $log->action }}</div>
                    <div class="text-gray-400">{{ $log->created_at->diffForHumans() }}</div>
                </div>
                @empty
                <p class="text-xs text-gray-400">No activity yet.</p>
                @endforelse
            </div>
        </div>
        @endcan

    </div>

</div>
@endsection
