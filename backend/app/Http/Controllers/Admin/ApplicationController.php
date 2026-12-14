<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobOffer;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $applications = JobApplication::with(['candidate', 'job.company'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('candidate',
                    fn ($c) => $c->where('name', 'like', '%' . $request->q . '%')->orWhere('email', 'like', '%' . $request->q . '%'))
                ->orWhereHas('job', fn ($j) => $j->where('title', 'like', '%' . $request->q . '%')))
            ->latest()->paginate(15)->withQueryString();

        $counts = JobApplication::selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');
        return view('admin.applications.index', compact('applications', 'counts'));
    }

    public function show(JobApplication $application)
    {
        $application->load(['candidate.candidateProfile', 'job.company', 'resume',
            'answers.question', 'notes.author', 'statusHistories.changedBy', 'interviews.feedback', 'offers']);
        return view('admin.applications.show', compact('application'));
    }

    public function interviews(Request $request)
    {
        $interviews = Interview::with(['application.job.company', 'application.candidate'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('scheduled_at')->paginate(15);
        return view('admin.applications.interviews', compact('interviews'));
    }

    public function offers(Request $request)
    {
        $offers = JobOffer::with(['application.job.company', 'application.candidate'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')->paginate(15);
        return view('admin.applications.offers', compact('offers'));
    }
}
