@extends('layouts.admin')
@section('title', 'Audit Log')

@section('content')
<div class="space-y-4">

    <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold text-gray-900">Audit Log</h2>
        <a href="{{ route('admin.audit-log.export', request()->query()) }}"
           class="text-sm border border-gray-200 text-gray-600 hover:bg-gray-50 px-4 py-1.5 rounded transition">
            Export CSV
        </a>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.audit-log.index') }}" class="bg-white rounded-lg border border-gray-200 p-4 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Action</label>
            <select name="action" class="border border-gray-300 rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">All Actions</option>
                @foreach($distinctActions as $a)
                <option value="{{ $a }}" {{ request('action') === $a ? 'selected' : '' }}>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">User</label>
            <select name="user_id" class="border border-gray-300 rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Any User</option>
                <option value="system" {{ request('user_id') === 'system' ? 'selected' : '' }}>System</option>
                @foreach($users as $u)
                <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Record Type</label>
            <input type="text" name="auditable_type" value="{{ request('auditable_type') }}" placeholder="e.g. Show, User"
                   class="border border-gray-300 rounded px-3 py-1.5 text-sm w-32 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">IP Address</label>
            <input type="text" name="ip_address" value="{{ request('ip_address') }}" placeholder="e.g. 127.0.0.1"
                   class="border border-gray-300 rounded px-3 py-1.5 text-sm w-32 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">From</label>
            <input type="date" name="from" value="{{ request('from') }}"
                   class="border border-gray-300 rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">To</label>
            <input type="date" name="to" value="{{ request('to') }}"
                   class="border border-gray-300 rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <button type="submit" class="px-4 py-1.5 bg-gray-800 text-white text-sm rounded hover:bg-gray-900 transition">Filter</button>
        <a href="{{ route('admin.audit-log.index') }}" class="text-sm text-gray-500 hover:text-gray-700 py-1.5">Reset</a>
    </form>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden" x-data="{ expanded: null }">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Timestamp</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">User</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Action</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">Record</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wide text-xs">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($logs as $log)
                <tr class="hover:bg-gray-50 cursor-pointer select-none"
                    x-on:click="expanded = expanded === {{ $log->id }} ? null : {{ $log->id }}">
                    <td class="px-4 py-3 tabular-nums text-gray-500 text-xs whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 text-gray-700 text-xs">
                        @if($log->user)
                        <span class="font-medium">{{ $log->user->name }}</span>
                        @else
                        <span class="text-gray-400 italic">System</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="font-mono text-xs bg-gray-100 px-2 py-0.5 rounded text-gray-700">{{ $log->action }}</span>
                    </td>
                    <td class="px-4 py-3 text-gray-600 text-xs">
                        @if($log->auditable_type)
                        {{ class_basename($log->auditable_type) }}
                        @if($log->auditable_id)
                        <span class="text-gray-400">#{{ $log->auditable_id }}</span>
                        @endif
                        @else
                        <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-400 text-xs">{{ $log->ip_address ?? '—' }}</td>
                </tr>

                {{-- Expanded row --}}
                <tr x-show="expanded === {{ $log->id }}" x-cloak class="bg-amber-50/30">
                    <td colspan="5" class="px-4 py-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            @php
                                $oldVals = $log->old_values ?? [];
                                $newVals = $log->new_values ?? [];
                                $allKeys = array_unique(array_merge(array_keys($oldVals), array_keys($newVals)));
                            @endphp

                            @if(!empty($allKeys))
                            <div>
                                <div class="font-semibold text-gray-500 mb-2 uppercase tracking-wide">Changes</div>
                                <table class="min-w-full text-xs border border-gray-100 rounded overflow-hidden">
                                    <thead class="bg-gray-100">
                                        <tr>
                                            <th class="px-2 py-1 text-left text-gray-500">Key</th>
                                            <th class="px-2 py-1 text-left text-gray-500">Old</th>
                                            <th class="px-2 py-1 text-left text-gray-500">New</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @foreach($allKeys as $key)
                                        @php
                                            $old = $oldVals[$key] ?? null;
                                            $new = $newVals[$key] ?? null;
                                            $changed = array_key_exists($key, $oldVals) && array_key_exists($key, $newVals) && $old !== $new;
                                            $added = !array_key_exists($key, $oldVals) && array_key_exists($key, $newVals);
                                            $removed = array_key_exists($key, $oldVals) && !array_key_exists($key, $newVals);
                                        @endphp
                                        <tr class="{{ $changed ? 'bg-yellow-50' : ($added ? 'bg-green-50' : ($removed ? 'bg-red-50' : '')) }}">
                                            <td class="px-2 py-1 font-mono text-gray-700">{{ $key }}</td>
                                            <td class="px-2 py-1 text-red-700 max-w-xs truncate">
                                                {{ is_array($old) ? json_encode($old) : ($old ?? '—') }}
                                            </td>
                                            <td class="px-2 py-1 text-green-700 max-w-xs truncate">
                                                {{ is_array($new) ? json_encode($new) : ($new ?? '—') }}
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @else
                            <div>
                                <div class="font-semibold text-gray-500 mb-2">Old Values</div>
                                <pre class="bg-white border border-gray-200 rounded p-3 text-gray-700 overflow-x-auto whitespace-pre-wrap">{{ $log->old_values ? json_encode($log->old_values, JSON_PRETTY_PRINT) : 'None' }}</pre>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-500 mb-2">New Values</div>
                                <pre class="bg-white border border-gray-200 rounded p-3 text-gray-700 overflow-x-auto whitespace-pre-wrap">{{ $log->new_values ? json_encode($log->new_values, JSON_PRETTY_PRINT) : 'None' }}</pre>
                            </div>
                            @endif

                            <div class="md:col-span-2 text-gray-400 text-xs mt-1">
                                User agent: {{ $log->user_agent ?? '—' }}
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-5 py-8 text-center text-gray-400">No audit log entries found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-gray-100">
            {{ $logs->links() }}
        </div>
    </div>

</div>
@endsection
