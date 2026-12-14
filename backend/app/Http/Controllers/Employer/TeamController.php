<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\CompanyMember;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TeamController extends Controller
{
    public function index()
    {
        $company = $this->company();
        $members = $company->members()->with('user')->orderBy('role')->get();
        $limit = app(\App\Services\SubscriptionService::class)
            ->remaining(auth()->user(), 'team_members');

        return view('employer.team.index', compact('company', 'members', 'limit'));
    }

    public function invite(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:150',
            'role' => 'required|in:admin,recruiter,viewer',
        ]);

        $company = $this->company();
        $remaining = app(\App\Services\SubscriptionService::class)
            ->remaining(auth()->user(), 'team_members');
        if ($remaining !== null && $remaining <= 0) {
            return back()->with('error', 'Team member limit reached for your plan.');
        }

        $user = User::firstOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'password' => Hash::make($password = Str::random(12)),
                'user_type' => 'employer',
                'status' => 'active',
            ]
        );

        $user->roles()->syncWithoutDetaching([Role::where('name', 'employer')->value('id')]);
        \App\Models\EmployerProfile::firstOrCreate(['user_id' => $user->id], [
            'company_id' => $company->id, 'is_owner' => false,
        ]);

        $member = $company->members()->updateOrCreate(
            ['user_id' => $user->id],
            ['role' => $data['role'], 'is_active' => true, 'joined_at' => now()]
        );

        app(\App\Services\NotificationService::class)->send($user, 'welcome', [
            'message' => 'You were added to ' . $company->name . ' team. Login to get started.'
                . (isset($password) ? ' Temporary password: ' . $password : ''),
        ]);

        return back()->with('success', 'Team member added.');
    }

    public function toggle(CompanyMember $member)
    {
        abort_unless($member->company_id === $this->company()->id, 403);
        abort_if($member->role === 'owner', 422, 'Cannot deactivate the owner.');
        $member->update(['is_active' => !$member->is_active]);
        return back()->with('success', 'Member ' . ($member->is_active ? 'activated' : 'deactivated') . '.');
    }

    public function remove(CompanyMember $member)
    {
        abort_unless($member->company_id === $this->company()->id, 403);
        abort_if($member->role === 'owner', 422, 'Cannot remove the owner.');
        $member->delete();
        return back()->with('success', 'Member removed.');
    }

    private function company(): \App\Models\Company
    {
        $company = auth()->user()->company();
        abort_unless($company, 404);
        return $company;
    }
}
