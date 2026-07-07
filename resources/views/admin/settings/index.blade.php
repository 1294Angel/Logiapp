@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
<div class="max-w-3xl space-y-6">

    <div>
        <h2 class="text-lg font-semibold text-gray-800">Settings</h2>
        <p class="text-sm text-gray-500">System-wide configuration. Changes take effect immediately.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="bg-white border border-gray-200 rounded-lg divide-y divide-gray-100">
            @forelse($settings as $setting)
            <div class="px-6 py-4 flex items-start justify-between gap-6">
                <div class="flex-1 min-w-0 pt-0.5">
                    <label for="setting_{{ $setting->key }}"
                           class="block text-sm font-medium text-gray-700">{{ $setting->label }}</label>
                    <p class="text-xs text-gray-400 mt-0.5 font-mono">{{ $setting->key }}</p>
                </div>
                <div class="w-72 shrink-0">
                    @if($setting->type === 'boolean')
                    <input type="hidden" name="settings[{{ $setting->key }}]" value="0">
                    <input type="checkbox"
                           id="setting_{{ $setting->key }}"
                           name="settings[{{ $setting->key }}]"
                           value="1"
                           @checked($setting->value == '1')
                           class="mt-1 rounded border-gray-300 text-amber-500 focus:ring-amber-500">
                    @elseif($setting->type === 'number')
                    <input type="number"
                           id="setting_{{ $setting->key }}"
                           name="settings[{{ $setting->key }}]"
                           value="{{ old("settings.{$setting->key}", $setting->value) }}"
                           step="0.001"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    @elseif($setting->type === 'textarea')
                    <textarea id="setting_{{ $setting->key }}"
                              name="settings[{{ $setting->key }}]"
                              rows="3"
                              class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500 resize-y">{{ old("settings.{$setting->key}", $setting->value) }}</textarea>
                    @else
                    <input type="text"
                           id="setting_{{ $setting->key }}"
                           name="settings[{{ $setting->key }}]"
                           value="{{ old("settings.{$setting->key}", $setting->value) }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-amber-500">
                    @endif
                </div>
            </div>
            @empty
            <div class="px-6 py-4 text-sm text-gray-400">No settings found.</div>
            @endforelse
        </div>

        <div>
            <button type="submit"
                    class="bg-amber-500 hover:bg-amber-400 text-gray-950 text-sm font-semibold px-5 py-2 rounded transition">
                Save Settings
            </button>
        </div>
    </form>

</div>
@endsection
