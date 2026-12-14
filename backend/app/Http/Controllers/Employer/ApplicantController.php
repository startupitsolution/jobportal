<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Services\DocumentService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApplicantController extends Controller
{
    private const STATUSES = ['applied', 'in_review', 'shortlisted', 'interview_scheduled', 'assessment', 'offered', 'hired', 'rejected', 'withdrawn'];

    public function index(Request $request)
    {
        $company = $this->company();

        $applications = JobApplication::with(['candidate.candidateProfile', 'job', 'resume'])
            ->whereHas('job', fn ($q) => $q->where('company_id', $company->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('job_id'), fn ($q) => $q->where('job_id', $request->job_id))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('candidate',
                fn ($c) => $c->where('name', 'like', '%' . $request->q . '%')->orWhere('email', 'like', '%' . $request->q . '%')))
            ->latest()->paginate(15)->withQueryString();

        $counts = JobApplication::whereHas('job', fn ($q) => $q->where('company_id', $company->id))
            ->selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');

        $jobs = $company->jobs()->orderByDesc('created_at')->get(['id', 'title']);

        return view('employer.applicants.index', compact('applications', 'counts', 'jobs'));
    }

    public function board(Request $request)
    {
        $company = $this->company();
        $query = JobApplication::with(['candidate', 'job'])
            ->whereHas('job', fn ($q) => $q->where('company_id', $company->id));

        if ($request->filled('job_id')) {
            $query->where('job_id', $request->job_id);
        }

        $applications = $query->latest()->get()->groupBy('status');
        $jobs = $company->jobs()->orderByDesc('created_at')->get(['id', 'title']);
        $statuses = self::STATUSES;

        return view('employer.applicants.board', compact('applications', 'jobs', 'statuses'));
    }

    public function show(JobApplication $application)
    {
        $this->owns($application);
        $application->load([
            'candidate.candidateProfile.experiences',
            'candidate.candidateProfile.educations',
            'candidate.candidateProfile.skills',
            'candidate.candidateProfile.documents',
            'job', 'resume.template', 'answers.question',
            'notes.author', 'statusHistories.changedBy',
            'interviews.feedback', 'offers',
        ]);

        return view('employer.applicants.show', compact('application'));
    }

    public function updateStatus(Request $request, JobApplication $application)
    {
        $this->owns($application);
        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'note' => 'nullable|string|max:1000',
        ]);

        $application->changeStatus($data['status'], auth()->id(), $data['note'] ?? null);

        app(NotificationService::class)->send($application->candidate_id, 'application_status', [
            'job_title' => $application->job->title,
            'company_name' => $application->job->company->name,
            'status' => str_replace('_', ' ', $data['status']),
            'action_url' => route('candidate.applications.show', $application),
        ]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'status' => $data['status']])
            : back()->with('success', 'Status updated.');
    }

    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:job_applications,id',
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $company = $this->company();
        $updated = JobApplication::whereIn('id', $data['ids'])
            ->whereHas('job', fn ($q) => $q->where('company_id', $company->id))
            ->get()
            ->each(fn ($app) => $app->changeStatus($data['status'], auth()->id()))
            ->count();

        return back()->with('success', "{$updated} applications updated.");
    }

    public function addNote(Request $request, JobApplication $application)
    {
        $this->owns($application);
        $request->validate(['note' => 'required|string|max:3000']);

        $application->notes()->create([
            'author_id' => auth()->id(),
            'note' => $request->note,
        ]);

        return back()->with('success', 'Note added.');
    }

    public function viewResume(JobApplication $application)
    {
        $this->owns($application);
        $application->load('candidate.candidateProfile', 'resume');

        // Record resume-view usage
        app(\App\Services\SubscriptionService::class)->recordUsage(auth()->user(), 'candidate_profiles');

        return view('employer.applicants.resume', compact('application'));
    }

    public function downloadResume(JobApplication $application, DocumentService $docs)
    {
        $this->owns($application);

        $doc = $application->resume_document ?? null;
        if (!$doc) {
            $doc = $application->candidate->candidateProfile?->documents()
                ->where('type', 'resume')->where('is_primary', true)->first();
        }

        if ($doc && $docs->privatePathExists($doc->file_path)) {
            return $docs->downloadPrivate($doc->file_path, $doc->file_name);
        }

        if ($application->resume) {
            // Render built resume as printable HTML
            $html = app(\App\Services\ResumeBuilderService::class)->renderHtml($application->resume);
            return response($html)->header('Content-Type', 'text/html');
        }

        return back()->with('error', 'No resume attached to this application.');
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
