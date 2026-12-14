<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNavigationItem;
use App\Models\AppOnboardingScreen;
use App\Models\AppVersion;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->except(['_token', '_method']);

        foreach ($data as $key => $value) {
            $setting = Setting::where('key', $key)->first();
            if ($setting) {
                $setting->update(['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]);
            }
        }

        // Handle unchecked checkboxes (booleans)
        foreach (Setting::where('type', 'boolean')->pluck('key') as $key) {
            if (!array_key_exists($key, $data)) {
                Setting::where('key', $key)->update(['value' => '0']);
            }
        }

        Setting::flushCache();
        return back()->with('success', 'Settings saved.');
    }

    public function branding()
    {
        $settings = Setting::whereIn('group', ['branding', 'theme', 'contact', 'social'])
            ->orderBy('group')->get()->keyBy('key');
        return view('admin.settings.branding', compact('settings'));
    }

    public function updateBranding(Request $request)
    {
        $data = $request->validate([
            'site_name' => 'required|string|max:100',
            'site_tagline' => 'nullable|string|max:150',
            'primary_color' => 'nullable|string|max:10',
            'secondary_color' => 'nullable|string|max:10',
            'accent_color' => 'nullable|string|max:10',
            'site_logo' => 'nullable|image|max:1024',
            'site_favicon' => 'nullable|image|max:512',
        ]);

        foreach (['site_name', 'site_tagline', 'primary_color', 'secondary_color', 'accent_color'] as $key) {
            if (isset($data[$key])) Setting::set($key, $data[$key]);
        }
        if ($request->hasFile('site_logo')) {
            Setting::set('site_logo', $request->file('site_logo')->store('branding', 'public'));
        }
        if ($request->hasFile('site_favicon')) {
            Setting::set('site_favicon', $request->file('site_favicon')->store('branding', 'public'));
        }

        Setting::flushCache();
        return back()->with('success', 'Branding updated.');
    }

    public function appManagement()
    {
        return view('admin.settings.app', [
            'navItems' => AppNavigationItem::orderBy('role')->orderBy('sort_order')->get(),
            'versions' => AppVersion::latest()->take(10)->get(),
            'onboarding' => AppOnboardingScreen::orderBy('sort_order')->get(),
        ]);
    }

    public function toggleNavItem(AppNavigationItem $item)
    {
        $item->update(['is_active' => !$item->is_active]);
        return back()->with('success', 'Navigation item toggled.');
    }

    public function storeAppVersion(Request $request)
    {
        $data = $request->validate([
            'platform' => 'required|in:android,ios',
            'version' => 'required|string|max:20',
            'min_supported_version' => 'nullable|string|max:20',
            'force_update' => 'boolean',
            'release_notes' => 'nullable|string|max:2000',
        ]);
        AppVersion::create($data);
        return back()->with('success', 'App version registered.');
    }

    public function storeOnboarding(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
            'image' => 'nullable|image|max:2048',
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('onboarding', 'public');
        }
        AppOnboardingScreen::create($data + ['is_active' => true]);
        return back()->with('success', 'Onboarding screen added.');
    }

    public function updateOnboarding(Request $request, AppOnboardingScreen $screen)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
            'image' => 'nullable|image|max:2048',
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('onboarding', 'public');
        }
        $data['is_active'] = $request->boolean('is_active');
        $screen->update($data);
        return back()->with('success', 'Screen updated.');
    }

    public function destroyOnboarding(AppOnboardingScreen $screen)
    {
        $screen->delete();
        return back()->with('success', 'Screen deleted.');
    }

    public function clearCache()
    {
        Artisan::call('cache:clear');
        Artisan::call('view:clear');
        Artisan::call('config:clear');
        return back()->with('success', 'Application caches cleared.');
    }
}
