<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $company = $user->company();

        if (!$company) {
            return view('employer.no-company');
        }

        $jobIds = $company->jobs()->pluck('id');

        $stats = [
            'active_jobs' => $company->jobs()->where('status', 'active')->count(),
            'total_jobs' => $company->jobs()->count(),
            'total_applicants' => JobApplication::whereIn('job_id', $jobIds)->count(),
            'new_applicants' => JobApplication::whereIn('job_id', $jobIds)->where('status', 'applied')->count(),
            'shortlisted' => JobApplication::whereIn('job_id', $jobIds)->where('status', 'shortlisted')->count(),
            'interviews' => \App\Models\Interview::whereHas('application', fn ($q) => $q->whereIn('job_id', $jobIds))
                ->where('status', 'scheduled')->where('scheduled_at', '>=', now())->count(),
            'hired' => JobApplication::whereIn('job_id', $jobIds)->where('status', 'hired')->count(),
        ];

        // New applicants: last 30 days vs the previous 30 days
        $appsLast30 = JobApplication::whereIn('job_id', $jobIds)->where('applied_at', '>=', now()->subDays(30))->count();
        $appsPrev30 = JobApplication::whereIn('job_id', $jobIds)->whereBetween('applied_at', [now()->subDays(60), now()->subDays(30)])->count();
        $appsDelta = $appsPrev30 > 0 ? round(($appsLast30 - $appsPrev30) / $appsPrev30 * 100, 1) : ($appsLast30 > 0 ? 100 : 0);

        $recentApplications = JobApplication::with(['candidate.candidateProfile', 'job'])
            ->whereIn('job_id', $jobIds)->latest()->take(8)->get();

        $topJobs = $company->jobs()->withCount('applications')
            ->orderByDesc('applications_count')->take(5)->get();

        $subscription = app(\App\Services\SubscriptionService::class)->activeSubscription($user);
        $remaining = app(\App\Services\SubscriptionService::class)->remaining($user, 'job_posts');

        return view('employer.dashboard', compact('user', 'company', 'stats', 'appsDelta', 'recentApplications', 'topJobs', 'subscription', 'remaining'));
    }
}
