<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        $company = auth()->user()->company();
        abort_unless($company, 404);

        $jobIds = $company->jobs()->pluck('id');

        $applicationsByDay = JobApplication::whereIn('job_id', $jobIds)
            ->where('applied_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(applied_at) as date, COUNT(*) as cnt')
            ->groupBy('date')->orderBy('date')->pluck('cnt', 'date');

        $funnel = JobApplication::whereIn('job_id', $jobIds)
            ->selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');

        $jobPerformance = $company->jobs()->withCount('applications', 'views')
            ->orderByDesc('applications_count')->take(10)->get();

        $topSources = JobApplication::whereIn('job_id', $jobIds)
            ->join('jobs', 'jobs.id', '=', 'job_applications.job_id')
            ->selectRaw('jobs.title, COUNT(*) as cnt')
            ->groupBy('jobs.title')->orderByDesc('cnt')->take(5)->get();

        return view('employer.analytics', compact('applicationsByDay', 'funnel', 'jobPerformance', 'topSources'));
    }
}
