<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InterviewController extends Controller
{
    public function index(Request $request)
    {
        $company = $this->company();

        $interviews = Interview::with(['application.job', 'application.candidate'])
            ->whereHas('application.job', fn ($q) => $q->where('company_id', $company->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('scheduled_at')->paginate(12);

        $upcoming = Interview::with(['application.job', 'application.candidate'])
            ->whereHas('application.job', fn ($q) => $q->where('company_id', $company->id))
            ->where('status', 'scheduled')->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')->take(6)->get();

        return view('employer.interviews.index', compact('interviews', 'upcoming'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'application_id' => 'required|exists:job_applications,id',
            'type' => 'required|in:online,phone,in_person',
            'scheduled_at' => 'required|date|after:now',
            'location' => 'nullable|string|max:255',
            'meeting_link' => 'nullable|url|max:500',
            'interviewer_name' => 'nullable|string|max:150',
            'instructions' => 'nullable|string|max:2000',
        ]);

        $application = JobApplication::with('job', 'candidate')->findOrFail($data['application_id']);
        $this->owns($application);

        $interview = $application->interviews()->create([
            'title' => 'Interview — ' . $application->job->title,
            'scheduled_by' => auth()->id(),
            'scheduled_at' => $data['scheduled_at'],
            'type' => $data['type'],
            'location' => $data['location'] ?? null,
            'meeting_link' => $data['meeting_link'] ?? null,
            'interviewer_name' => $data['interviewer_name'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'status' => 'scheduled',
        ]);

        $application->changeStatus('interview_scheduled', auth()->id());

        app(NotificationService::class)->send($application->candidate_id, 'interview_scheduled', [
            'job_title' => $application->job->title,
            'date' => $interview->scheduled_at->format('d M Y'),
            'time' => $interview->scheduled_at->format('h:i A'),
            'instructions' => $interview->instructions ?? '',
            'action_url' => route('candidate.interviews.index'),
        ]);

        return back()->with('success', 'Interview scheduled and candidate notified.');
    }

    public function update(Request $request, Interview $interview)
    {
        $this->owns($interview->application);

        $data = $request->validate([
            'type' => 'required|in:online,phone,in_person',
            'scheduled_at' => 'required|date',
            'location' => 'nullable|string|max:255',
            'meeting_link' => 'nullable|url|max:500',
            'interviewer_name' => 'nullable|string|max:150',
            'instructions' => 'nullable|string|max:2000',
        ]);

        $interview->update($data);
        return back()->with('success', 'Interview updated.');
    }

    public function cancel(Interview $interview)
    {
        $this->owns($interview->application);
        $interview->update(['status' => 'cancelled']);
        return back()->with('success', 'Interview cancelled.');
    }

    public function feedback(Request $request, Interview $interview)
    {
        $this->owns($interview->application);

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comments' => 'nullable|string|max:3000',
            'recommendation' => 'required|in:strong_yes,yes,maybe,no,strong_no',
        ]);

        $interview->feedback()->updateOrCreate(
            ['reviewer_id' => auth()->id()],
            [
                'rating' => $data['rating'],
                'feedback' => $data['comments'] ?? '',
                'recommendation' => $data['recommendation'],
            ]
        );

        $interview->update(['status' => 'completed']);
        return back()->with('success', 'Feedback recorded.');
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
