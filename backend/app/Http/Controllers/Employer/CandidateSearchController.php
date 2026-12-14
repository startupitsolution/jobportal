<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Models\TalentPool;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class CandidateSearchController extends Controller
{
    public function __construct(private SubscriptionService $subscription) {}

    public function index(Request $request)
    {
        $profiles = $this->query($request)->paginate(12)->withQueryString();

        return view('employer.candidates.index', [
            'profiles' => $profiles,
            'skills' => Skill::where('is_active', true)->orderBy('name')->get(),
            'remaining' => $this->subscription->remaining(auth()->user(), 'candidate_profiles'),
        ]);
    }

    public function show(Request $request, \App\Models\User $user)
    {
        $remaining = $this->subscription->remaining($request->user(), 'candidate_profiles');
        if ($remaining !== null && $remaining <= 0) {
            return redirect()->route('employer.subscription.index')
                ->with('error', 'Candidate profile view limit reached. Upgrade your plan.');
        }

        $profile = $user->candidateProfile()->with([
            'experiences', 'educations', 'skills', 'projects', 'certifications',
        ])->firstOrFail();

        abort_unless(in_array($profile->profile_visibility, ['public', 'registered']), 404);

        $this->subscription->recordUsage($request->user(), 'candidate_profiles');
        $profile->profileViews()->create([
            'viewer_id' => auth()->id(),
            'ip_address' => $request->ip(),
        ]);

        $isSaved = $request->user()->company()
            ?->savedCandidates()->where('candidate_id', $user->id)->exists();

        return view('employer.candidates.show', compact('user', 'profile', 'isSaved'));
    }

    public function save(\App\Models\User $user)
    {
        $company = $this->company();
        $company->savedCandidates()->syncWithoutDetaching([
            $user->id => ['saved_by' => auth()->id()],
        ]);
        return response()->json(['success' => true, 'message' => 'Candidate saved.']);
    }

    public function unsave(\App\Models\User $user)
    {
        $this->company()->savedCandidates()->detach($user->id);
        return response()->json(['success' => true, 'message' => 'Candidate removed.']);
    }

    public function saved()
    {
        $saved = $this->company()->savedCandidates()
            ->with('candidateProfile.skills')->paginate(12);
        $pools = $this->company()->talentPools()->withCount('members')->get();

        return view('employer.candidates.saved', compact('saved', 'pools'));
    }

    public function talentPools()
    {
        $pools = $this->company()->talentPools()->with('members.user.candidateProfile')->get();
        return view('employer.candidates.pools', compact('pools'));
    }

    public function createPool(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);
        $this->company()->talentPools()->create($data);
        return back()->with('success', 'Talent pool created.');
    }

    private function query(Request $request)
    {
        return CandidateProfile::query()
            ->whereIn('profile_visibility', ['public', 'registered'])
            ->where('searchable', true)
            ->with(['user:id,name,avatar', 'skills'])
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($qb) use ($request) {
                $qb->where('headline', 'like', '%' . $request->q . '%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%' . $request->q . '%'));
            }))
            ->when($request->filled('skills'), fn ($q) => $q->whereHas('skills',
                fn ($s) => $s->whereIn('skills.id', (array) $request->skills)))
            ->when($request->filled('location'), fn ($q) => $q->where('current_location', 'like', '%' . $request->location . '%'))
            ->when($request->filled('min_experience'), fn ($q) => $q->where('total_experience_years', '>=', (int) $request->min_experience))
            ->when($request->filled('max_experience'), fn ($q) => $q->where('total_experience_years', '<=', (int) $request->max_experience))
            ->when($request->filled('work_mode'), fn ($q) => $q->where('preferred_work_mode', $request->work_mode))
            ->when($request->filled('notice_period'), fn ($q) => $q->where('notice_period', $request->notice_period))
            ->latest();
    }

    private function company(): \App\Models\Company
    {
        $company = auth()->user()->company();
        abort_unless($company, 404);
        return $company;
    }
}
