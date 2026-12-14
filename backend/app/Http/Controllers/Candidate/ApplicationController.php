<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $applications = auth()->user()->applications()
            ->with(['job.company', 'job.jobType', 'resume'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = auth()->user()->applications()
            ->selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');

        return view('candidate.applications.index', compact('applications', 'counts'));
    }

    public function show(JobApplication $application)
    {
        abort_unless($application->candidate_id === auth()->id(), 403);

        $application->load([
            'job.company', 'job.jobType', 'job.workMode', 'job.city',
            'answers.question', 'statusHistories.changedBy', 'resume',
            'interviews.feedback', 'offers',
        ]);

        return view('candidate.applications.show', compact('application'));
    }

    public function withdraw(JobApplication $application)
    {
        abort_unless($application->candidate_id === auth()->id(), 403);
        abort_unless(in_array($application->status, ['applied', 'in_review']), 422, 'Cannot withdraw at this stage.');

        $application->changeStatus('withdrawn', auth()->id());

        return back()->with('success', 'Application withdrawn.');
    }

    public function interviews()
    {
        $base = fn () => \App\Models\Interview::with(['application.job.company'])
            ->whereHas('application', fn ($q) => $q->where('candidate_id', auth()->id()));

        $interviews = $base()->orderByDesc('scheduled_at')->paginate(10);
        $upcoming = $base()->where('status', 'scheduled')->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')->get();

        return view('candidate.interviews', compact('interviews', 'upcoming'));
    }

    public function offers()
    {
        $offers = \App\Models\JobOffer::with(['application.job.company'])
            ->whereHas('application', fn ($q) => $q->where('candidate_id', auth()->id()))
            ->orderByDesc('created_at')->paginate(10);

        return view('candidate.offers', compact('offers'));
    }

    public function respondOffer(Request $request, \App\Models\JobOffer $offer)
    {
        abort_unless($offer->application->candidate_id === auth()->id(), 403);
        abort_unless($offer->status === 'sent', 422, 'This offer has already been handled.');

        $data = $request->validate([
            'action' => 'required|in:accept,decline',
            'note' => 'nullable|string|max:1000',
        ]);

        $offer->update([
            'status' => $data['action'] === 'accept' ? 'accepted' : 'declined',
            'responded_at' => now(),
            'candidate_note' => $data['note'],
        ]);

        if ($data['action'] === 'accept') {
            $offer->application->changeStatus('hired', auth()->id());
        }

        app(\App\Services\NotificationService::class)->send($offer->application->job->posted_by, 'application_status', [
            'title' => 'Offer ' . $data['action'] . 'ed',
            'message' => auth()->user()->name . ' ' . $data['action'] . 'ed the offer for ' . $offer->application->job->title,
            'job_title' => $offer->application->job->title,
            'status' => $data['action'] . 'ed',
        ]);

        return back()->with('success', 'Offer ' . $data['action'] . 'ed.');
    }
}
