@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">

    {{-- Welcome --}}
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Welcome back, {{ auth()->user()->name }}</h2>
        <p class="text-sm text-gray-500 mt-1">{{ auth()->user()->roles->pluck('name')->map(fn($r) => ucfirst($r))->join(', ') }}</p>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg border border-gray-200 p-5">
            <div class="text-sm text-gray-500 font-medium">Total Users</div>
            <div class="text-3xl font-bold text-gray-900 mt-1">{{ $totalUsers }}</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-5">
            <div class="text-sm text-gray-500 font-medium">Total Groups</div>
            <div class="text-3xl font-bold text-gray-900 mt-1">{{ $totalGroups }}</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-5">
            <div class="text-sm text-gray-500 font-medium">Total Shows</div>
            <div class="text-3xl font-bold text-gray-900 mt-1">{{ $totalShows }}</div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-5">
            <div class="text-sm text-gray-500 font-medium">Upcoming Shows</div>
            <div class="text-3xl font-bold text-gray-900 mt-1">{{ $upcomingShows }}</div>
        </div>
        @can('view logistics')
        <a href="{{ route('admin.logistics.index') }}" class="block bg-white rounded-lg border {{ $pendingIssues > 0 ? 'border-red-200 bg-red-50' : 'border-gray-200' }} p-5 hover:shadow-sm transition">
            <div class="text-sm {{ $pendingIssues > 0 ? 'text-red-500' : 'text-gray-500' }} font-medium">Pending Issues</div>
            <div class="text-3xl font-bold {{ $pendingIssues > 0 ? 'text-red-600' : 'text-gray-900' }} mt-1">{{ $pendingIssues }}</div>
            <div class="text-xs {{ $pendingIssues > 0 ? 'text-red-400' : 'text-gray-400' }} mt-1">shows with unassigned passengers</div>
        </a>
        @endcan
    </div>

    {{-- Recent audit log --}}
    @can('assign roles')
    <div class="bg-white rounded-lg border border-gray-200">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Recent Activity</h3>
            <a href="{{ route('admin.audit-log.index') }}" class="text-sm text-indigo-600 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-gray-50">
            @forelse($recentAuditLogs as $log)
            <div class="px-5 py-3 flex items-center gap-4 text-sm">
                <span class="text-gray-400 w-36 shrink-0 tabular-nums">{{ $log->created_at->format('d M H:i') }}</span>
                <span class="font-mono text-xs bg-gray-100 px-2 py-0.5 rounded text-gray-700">{{ $log->action }}</span>
                <span class="text-gray-600 truncate">{{ $log->user?->name ?? 'System' }} — {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</span>
            </div>
            @empty
            <div class="px-5 py-8 text-center text-gray-400 text-sm">No activity yet.</div>
            @endforelse
        </div>
    </div>
    @endcan

</div>
@endsection
