<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobOffer;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function index()
    {
        $company = $this->company();
        $offers = JobOffer::with(['application.job', 'application.candidate'])
            ->whereHas('application.job', fn ($q) => $q->where('company_id', $company->id))
            ->orderByDesc('created_at')->paginate(12);

        return view('employer.offers.index', compact('offers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'application_id' => 'required|exists:job_applications,id',
            'designation' => 'required|string|max:150',
            'salary' => 'required|numeric|min:0',
            'salary_currency' => 'nullable|string|max:10',
            'salary_period' => 'nullable|in:monthly,yearly',
            'joining_date' => 'nullable|date|after:today',
            'employment_type' => 'nullable|string|max:50',
            'terms' => 'nullable|string|max:5000',
            'expires_at' => 'nullable|date|after:today',
        ]);

        $application = JobApplication::with('job', 'candidate')->findOrFail($data['application_id']);
        $this->owns($application);

        $offer = $application->offers()->create([
            'designation' => $data['designation'],
            'salary' => $data['salary'],
            'salary_currency' => $data['salary_currency'] ?? 'INR',
            'salary_period' => $data['salary_period'] ?? 'yearly',
            'joining_date' => $data['joining_date'] ?? null,
            'employment_type' => $data['employment_type'] ?? null,
            'terms' => $data['terms'] ?? null,
            'valid_until' => $data['expires_at'] ?? null,
            'status' => 'draft',
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('employer.offers.show', $offer)->with('success', 'Offer drafted. Review and send.');
    }

    public function show(JobOffer $offer)
    {
        $this->owns($offer->application);
        $offer->load('application.job.company', 'application.candidate');
        return view('employer.offers.show', compact('offer'));
    }

    public function send(JobOffer $offer)
    {
        $this->owns($offer->application);
        abort_unless($offer->status === 'draft', 422, 'Offer already sent.');

        $offer->update(['status' => 'sent']);
        $offer->application->changeStatus('offered', auth()->id());

        app(NotificationService::class)->send($offer->application->candidate_id, 'job_offer', [
            'company_name' => $offer->application->job->company->name,
            'designation' => $offer->designation,
            'action_url' => route('candidate.offers.index'),
        ]);

        return back()->with('success', 'Offer sent to candidate.');
    }

    public function revoke(JobOffer $offer)
    {
        $this->owns($offer->application);
        abort_if(in_array($offer->status, ['accepted', 'declined']), 422, 'Cannot revoke a finalized offer.');

        $offer->update(['status' => 'revoked']);
        return back()->with('success', 'Offer revoked.');
    }

    private function company(): \App\Models\Company
    {
        $company = auth()->user()->company();
        abort_unless($company, 404);
        return $company;
    }

    private function owns(JobApplication $application): void
    {
        abort_unless($application->job->company_id === $this->company()->id, 403);
    }
}
