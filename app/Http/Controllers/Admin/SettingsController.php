<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('assign roles'), 403);

        $settings = Setting::orderBy('label')->get();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        abort_unless(auth()->user()->can('assign roles'), 403);

        $settings = Setting::all();

        $changes = [];

        foreach ($settings as $setting) {
            $oldValue = $setting->value;
            $value = $request->input("settings.{$setting->key}");

            if ($setting->type === 'boolean') {
                $value = $request->boolean("settings.{$setting->key}") ? '1' : '0';
            }

            if ($value !== $oldValue) {
                $changes[$setting->key] = ['old' => $oldValue, 'new' => $value];
            }

            SettingsService::set($setting->key, $value);
        }

        if (! empty($changes)) {
            AuditService::log('settings.updated', null, [], $changes);
        }

        return back()->with('success', 'Settings saved.');
    }
}
