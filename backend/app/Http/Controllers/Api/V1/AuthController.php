<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\CandidateProfile;
use App\Models\CandidatePreference;
use App\Models\Company;
use App\Models\CompanyMember;
use App\Models\EmployerProfile;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends BaseApiController
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'role' => 'required|in:candidate,employer',
            'company_name' => 'required_if:role,employer|string|max:200',
        ]);

        if ($data['role'] === 'employer' && !Setting::get('allow_employer_registration', true)) {
            return $this->fail('Employer registration is disabled.', 403);
        }
        if ($data['role'] === 'candidate' && !Setting::get('allow_candidate_registration', true)) {
            return $this->fail('Candidate registration is disabled.', 403);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'user_type' => $data['role'],
            'status' => 'active',
        ]);

        if ($role = Role::where('name', $data['role'])->first()) {
            $user->roles()->attach($role->id);
        }

        if ($data['role'] === 'candidate') {
            $profile = CandidateProfile::create(['user_id' => $user->id, 'profile_visibility' => 'registered']);
            CandidatePreference::create(['candidate_profile_id' => $profile->id]);
        } else {
            $company = Company::create([
                'name' => $data['company_name'], 'email' => $data['email'],
                'verification_status' => 'pending', 'status' => 'active',
            ]);
            EmployerProfile::create(['user_id' => $user->id, 'company_id' => $company->id, 'is_owner' => true]);
            CompanyMember::create(['company_id' => $company->id, 'user_id' => $user->id, 'role' => 'owner', 'joined_at' => now()]);
        }

        $token = $user->createToken($request->input('device_name', 'mobile'))->plainTextToken;

        return $this->ok([
            'token' => $token,
            'user' => $this->userResource($user),
        ], 'Registration successful.', 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'nullable|string|max:50',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->fail('Invalid credentials.', 401);
        }

        if ($user->status !== 'active') {
            return $this->fail('Your account is ' . $user->status . '. Contact support.', 403);
        }

        $user->update(['last_login_at' => now()]);
        \App\Models\LoginHistory::create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->userAgent() ?? '', 0, 500),
            'device_type' => $request->input('device_name', 'mobile'),
            'successful' => true,
        ]);

        $token = $user->createToken($request->input('device_name', 'mobile'))->plainTextToken;

        return $this->ok(['token' => $token, 'user' => $this->userResource($user)]);
    }

    public function me(Request $request)
    {
        return $this->ok(['user' => $this->userResource($request->user())]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return $this->ok(null, 'Logged out.');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink($request->only('email'));
        return $status === Password::RESET_LINK_SENT
            ? $this->ok(null, 'Reset link sent to your email.')
            : $this->fail('Could not send reset link.', 422);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            fn (User $user, string $password) => $user->forceFill([
                'password' => Hash::make($password),
            ])->save()
        );

        return $status === Password::PASSWORD_RESET
            ? $this->ok(null, 'Password reset successful.')
            : $this->fail('Invalid or expired reset token.', 422);
    }

    public function verifyOtp(Request $request)
    {
        // OTP verification requires an SMS provider integration.
        // Endpoint present for future Twilio/MSG91 wiring.
        return $this->fail('OTP verification is not enabled on this server.', 501);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $user = $request->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return $this->fail('Current password is incorrect.', 422);
        }

        $user->update(['password' => Hash::make($request->password)]);
        $user->tokens()->where('id', '!=', $user->currentAccessToken()?->id)->delete();

        return $this->ok(null, 'Password changed.');
    }

    public function notificationPreferences(Request $request)
    {
        $prefs = \App\Models\NotificationPreference::where('user_id', $request->user()->id)->first();
        return $this->ok(['preferences' => $prefs]);
    }

    public function updateNotificationPreferences(Request $request)
    {
        $data = $request->validate([
            'email_enabled' => 'sometimes|boolean',
            'push_enabled' => 'sometimes|boolean',
            'sms_enabled' => 'sometimes|boolean',
            'job_alerts' => 'sometimes|boolean',
            'application_updates' => 'sometimes|boolean',
            'messages' => 'sometimes|boolean',
            'marketing' => 'sometimes|boolean',
            'system_updates' => 'sometimes|boolean',
        ]);

        $eventKeys = ['job_alerts', 'application_updates', 'messages', 'marketing', 'system_updates'];
        $eventPrefs = array_intersect_key($data, array_flip($eventKeys));
        $values = array_intersect_key($data, array_flip(['email_enabled', 'push_enabled', 'sms_enabled']));

        $existing = \App\Models\NotificationPreference::where('user_id', $request->user()->id)->first();
        if ($eventPrefs) {
            $values['event_preferences'] = array_merge($existing?->event_preferences ?? [], $eventPrefs);
        }
        if (!$values) {
            return $this->ok(['preferences' => $existing]);
        }

        $prefs = \App\Models\NotificationPreference::updateOrCreate(
            ['user_id' => $request->user()->id],
            $values
        );
        return $this->ok(['preferences' => $prefs]);
    }

    public function sessions(Request $request)
    {
        $currentId = $request->user()->currentAccessToken()?->id;
        return $this->ok([
            'sessions' => $request->user()->tokens()->latest('last_used_at')->get()
                ->map(fn ($t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'last_used_at' => $t->last_used_at?->toIso8601String(),
                    'created_at' => $t->created_at?->toIso8601String(),
                    'current' => $t->id === $currentId,
                ]),
        ]);
    }

    public function logoutOthers(Request $request)
    {
        $currentId = $request->user()->currentAccessToken()?->id;
        $request->user()->tokens()->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->delete();
        return $this->ok(null, 'Other sessions signed out.');
    }

    public function deleteAccount(Request $request)
    {
        $request->validate(['password' => 'required']);
        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return $this->fail('Incorrect password.', 422);
        }

        $user->tokens()->delete();
        $user->update(['status' => 'deleted']);
        $user->delete();

        return $this->ok(null, 'Account deleted.');
    }

    private function userResource(User $user): array
    {
        $user->loadMissing('roles', 'candidateProfile', 'employerProfile.company');
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar ? asset('storage/' . $user->avatar) : null,
            'user_type' => $user->user_type,
            'status' => $user->status,
            'roles' => $user->roles->pluck('name'),
            'company' => $user->employerProfile?->company ? [
                'id' => $user->employerProfile->company->id,
                'name' => $user->employerProfile->company->name,
                'verification_status' => $user->employerProfile->company->verification_status,
            ] : null,
            'profile_completion' => $user->candidateProfile?->profile_completion,
        ];
    }
}
