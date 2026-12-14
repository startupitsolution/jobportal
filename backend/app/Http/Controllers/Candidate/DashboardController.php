<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\Interview;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $profile = $user->candidateProfile;
        $profile?->recalculateCompletion();

        $stats = [
            'applications' => $user->applications()->count(),
            'in_review' => $user->applications()->whereIn('status', ['in_review', 'shortlisted', 'interview_scheduled'])->count(),
            'interviews' => Interview::whereHas('application', fn ($q) => $q->where('candidate_id', $user->id))
                ->where('scheduled_at', '>=', now())->where('status', 'scheduled')->count(),
            'offers' => $user->applications()->where('status', 'offered')->count(),
            'saved_jobs' => $user->savedJobs()->count(),
            'profile_views' => $profile?->profileViews()->count() ?? 0,
            'profile_completion' => $profile?->profile_completion ?? 0,
        ];

        $recentApplications = $user->applications()
            ->with(['job.company', 'job.jobType'])->latest()->take(5)->get();

        $recommendedJobs = Job::with(['company', 'city', 'jobType', 'skills'])
            ->published()
            ->when($profile?->skills()->exists(), fn ($q) => $q->whereHas('skills',
                fn ($s) => $s->whereIn('skills.id', $profile->skills()->pluck('skills.id'))))
            ->inRandomOrder()->take(6)->get();

        $upcomingInterviews = Interview::with(['application.job.company'])
            ->whereHas('application', fn ($q) => $q->where('candidate_id', $user->id))
            ->where('scheduled_at', '>=', now())->where('status', 'scheduled')
            ->orderBy('scheduled_at')->take(5)->get();

        return view('candidate.dashboard', compact('user', 'profile', 'stats', 'recentApplications', 'recommendedJobs', 'upcomingInterviews'));
    }

    public function savedJobs()
    {
        $savedJobs = auth()->user()->savedJobs()->with(['company', 'city', 'jobType'])->paginate(10);
        return view('candidate.saved-jobs', compact('savedJobs'));
    }

    public function followedCompanies()
    {
        $companies = auth()->user()->followedCompanies()
            ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
            ->paginate(10);
        return view('candidate.followed-companies', compact('companies'));
    }

    public function recommendedJobs()
    {
        $profile = auth()->user()->candidateProfile;
        $jobs = Job::with(['company', 'city', 'jobType', 'skills'])
            ->published()
            ->when($profile?->skills()->exists(), fn ($q) => $q->whereHas('skills',
                fn ($s) => $s->whereIn('skills.id', $profile->skills()->pluck('skills.id'))))
            ->latest('published_at')->paginate(12);
        return view('candidate.recommended-jobs', compact('jobs'));
    }
}
