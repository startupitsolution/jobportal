<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeatureFlag;
use Illuminate\Http\Request;

class FeatureFlagController extends Controller
{
    public function index()
    {
        $flags = FeatureFlag::orderBy('name')->get();
        return view('admin.settings.feature-flags', compact('flags'));
    }

    public function toggle(FeatureFlag $flag)
    {
        $flag->update(['is_enabled' => !$flag->is_enabled]);
        FeatureFlag::flushCache();
        return back()->with('success', $flag->name . ' ' . ($flag->is_enabled ? 'enabled' : 'disabled') . '.');
    }
}
