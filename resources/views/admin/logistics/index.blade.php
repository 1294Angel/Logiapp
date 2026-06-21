@extends('layouts.admin')

@section('title', 'Logistics')

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <h2 class="text-lg font-semibold text-gray-800">Logistics</h2>
    </div>

    @if($showStats->isEmpty())
    <div class="bg-white border border-gray-200 rounded-lg p-8 text-center">
        <p class="text-gray-400">No upcoming active shows found.</p>
    </div>
    @else
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Show</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Date</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Sort Status</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Assigned</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Unassigned</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($showStats as $stat)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $stat['show']->name }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $stat['show']->start_date->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">
                        @if($stat['sort_ran'])
                        <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded font-medium">Sort Run</span>
                        @else
                        <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded font-medium">Not Run</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $stat['assigned'] }}</td>
                    <td class="px-4 py-3">
                        @if($stat['unassigned'] > 0)
                        <span class="text-red-600 font-medium">{{ $stat['unassigned'] }}</span>
                        @else
                        <span class="text-gray-400">0</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.logistics.show', $stat['show']) }}"
                           class="text-amber-600 hover:text-amber-800 text-xs font-medium">
                            View →
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

</div>
@endsection
