<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\CandidateProfile;
use App\Models\CandidatePreference;
use App\Models\EmployerProfile;
use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            $this->logLoginAttempt($request, null, false);
            return back()->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if ($user->status !== 'active') {
            Auth::logout();
            return back()->withErrors(['email' => 'Your account is ' . $user->status . '. Please contact support.']);
        }

        $user->update(['last_login_at' => now()]);
        $this->logLoginAttempt($request, $user, true);

        return redirect()->intended($this->dashboardFor($user))->with('success', 'Welcome back, ' . $user->name . '!');
    }

    public function showRegister(Request $request)
    {
        $role = $request->query('role') === 'employer' ? 'employer' : 'candidate';
        return view('auth.register', compact('role'));
    }

    public function register(Request $request)
    {
        $role = $request->input('role') === 'employer' ? 'employer' : 'candidate';

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:candidate,employer'],
            'terms' => ['accepted'],
        ];

        if ($role === 'employer') {
            $rules['company_name'] = ['required', 'string', 'max:255'];
        }

        $data = $request->validate($rules);

        // Registration toggles
        if ($role === 'employer' && !\App\Models\Setting::get('allow_employer_registration', true)) {
            return back()->withErrors(['email' => 'Employer registration is currently disabled.']);
        }
        if ($role === 'candidate' && !\App\Models\Setting::get('allow_candidate_registration', true)) {
            return back()->withErrors(['email' => 'Candidate registration is currently disabled.']);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'user_type' => $role,
            'status' => 'active',
        ]);

        $roleModel = Role::where('name', $role)->first();
        if ($roleModel) $user->roles()->attach($roleModel->id);

        if ($role === 'candidate') {
            $profile = CandidateProfile::create([
                'user_id' => $user->id,
                'profile_visibility' => 'registered',
            ]);
            CandidatePreference::create(['candidate_profile_id' => $profile->id]);
        } else {
            // Create company for employer
            $company = \App\Models\Company::create([
                'name' => $data['company_name'],
                'email' => $data['email'],
                'verification_status' => 'pending',
                'status' => 'active',
            ]);
            EmployerProfile::create([
                'user_id' => $user->id,
                'company_id' => $company->id,
                'is_owner' => true,
            ]);
            \App\Models\CompanyMember::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'role' => 'owner',
                'joined_at' => now(),
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($this->dashboardFor($user))->with('success', 'Account created successfully!');
    }

    public function showForgot()
    {
        return view('auth.forgot-password');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink($request->only('email'));
        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])
                    ->setRememberToken(Str::random(60));
                $user->save();
                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password reset successfully. Please login.')
            : back()->withErrors(['email' => [__($status)]]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('success', 'You have been logged out.');
    }

    private function dashboardFor(User $user): string
    {
        return match (true) {
            $user->isAdmin() => route('admin.dashboard'),
            $user->isEmployer() => route('employer.dashboard'),
            default => route('candidate.dashboard'),
        };
    }

    private function logLoginAttempt(Request $request, ?User $user, bool $success): void
    {
        if (!$user) return;
        LoginHistory::create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->userAgent() ?? '', 0, 500),
            'device_type' => $request->header('X-Device-Type', 'web'),
            'successful' => $success,
        ]);
    }
}
