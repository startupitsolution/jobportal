<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function index()
    {
        $prefs = NotificationPreference::firstOrCreate(['user_id' => auth()->id()]);
        return view('employer.settings', compact('prefs'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $request->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Incorrect password.']);
        }

        $user->update(['password' => Hash::make($request->password)]);
        return back()->with('success', 'Password changed.');
    }

    public function updateNotifications(Request $request)
    {
        $prefs = NotificationPreference::firstOrCreate(['user_id' => auth()->id()]);
        $prefs->update([
            'email_enabled' => $request->boolean('email_enabled'),
            'push_enabled' => $request->boolean('push_enabled'),
            'sms_enabled' => $request->boolean('sms_enabled'),
            'event_preferences' => [
                'job_alerts' => $request->boolean('job_alerts'),
                'application_updates' => $request->boolean('application_updates'),
                'messages' => $request->boolean('messages'),
                'marketing' => $request->boolean('marketing'),
                'system_updates' => $request->boolean('system_updates'),
            ],
        ]);
        return back()->with('success', 'Preferences saved.');
    }
}
