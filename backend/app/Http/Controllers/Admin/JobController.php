<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobReport;
use App\Models\JobType;
use App\Models\Skill;
use App\Models\WorkMode;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $jobs = Job::with(['company', 'jobType', 'city'])
            ->withCount('applications')
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%' . $request->q . '%')
                ->orWhereHas('company', fn ($c) => $c->where('name', 'like', '%' . $request->q . '%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('category'), fn ($q) => $q->where('job_category_id', $request->category))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->when($request->boolean('remote'), fn ($q) => $q->where('is_remote', true))
            ->latest()->paginate(15)->withQueryString();

        $categories = JobCategory::where('is_active', true)->orderBy('name')->get();
        $counts = Job::selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');

        return view('admin.jobs.index', compact('jobs', 'categories', 'counts'));
    }

    public function create()
    {
        return view('admin.jobs.form', [
            'job' => new Job(),
            'categories' => JobCategory::where('is_active', true)->orderBy('name')->get(),
            'jobTypes' => JobType::where('is_active', true)->orderBy('sort_order')->get(),
            'workModes' => WorkMode::where('is_active', true)->orderBy('sort_order')->get(),
            'companies' => \App\Models\Company::where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'company_id' => 'required|exists:companies,id',
            'description' => 'required|string',
            'job_category_id' => 'required|exists:job_categories,id',
            'job_type_id' => 'required|exists:job_types,id',
            'work_mode_id' => 'nullable|exists:work_modes,id',
            'location_text' => 'nullable|string|max:150',
            'vacancies' => 'required|integer|min:1',
            'status' => ['required', Rule::in(['active', 'pending', 'draft'])],
        ]);

        $job = Job::create($data + [
            'posted_by' => auth()->id(),
            'published_at' => $data['status'] === 'active' ? now() : null,
            'approved_by' => $data['status'] === 'active' ? auth()->id() : null,
            'approved_at' => $data['status'] === 'active' ? now() : null,
        ]);

        return redirect()->route('admin.jobs.show', $job)->with('success', 'Job created.');
    }

    public function show(Job $job)
    {
        $job->load(['company', 'skills', 'jobType', 'workMode', 'category', 'city',
            'applications.candidate', 'screeningQuestions']);
        return view('admin.jobs.show', compact('job'));
    }

    public function edit(Job $job)
    {
        return view('admin.jobs.form', [
            'job' => $job,
            'categories' => JobCategory::where('is_active', true)->orderBy('name')->get(),
            'jobTypes' => JobType::where('is_active', true)->orderBy('sort_order')->get(),
            'workModes' => WorkMode::where('is_active', true)->orderBy('sort_order')->get(),
            'companies' => \App\Models\Company::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Job $job)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'job_category_id' => 'required|exists:job_categories,id',
            'job_type_id' => 'required|exists:job_types,id',
            'work_mode_id' => 'nullable|exists:work_modes,id',
            'location_text' => 'nullable|string|max:150',
            'vacancies' => 'required|integer|min:1',
            'status' => ['required', Rule::in(['draft', 'pending', 'active', 'paused', 'closed', 'expired'])],
        ]);
        $job->update($data);
        return redirect()->route('admin.jobs.show', $job)->with('success', 'Job updated.');
    }

    public function approve(Job $job)
    {
        $job->update([
            'status' => 'active',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'published_at' => now(),
            'rejection_reason' => null,
        ]);

        app(NotificationService::class)->send($job->posted_by, 'job_approved', [
            'job_title' => $job->title,
            'action_url' => route('employer.jobs.show', $job),
        ]);

        return back()->with('success', 'Job approved and published.');
    }

    public function reject(Request $request, Job $job)
    {
        $request->validate(['reason' => 'required|string|max:500']);
        $job->update(['status' => 'rejected', 'rejection_reason' => $request->reason]);
        return back()->with('success', 'Job rejected.');
    }

    public function toggleFeature(Job $job)
    {
        $job->update([
            'is_featured' => !$job->is_featured,
            'featured_until' => !$job->is_featured ? now()->addDays(30) : null,
        ]);
        return back()->with('success', 'Featured flag updated.');
    }

    public function close(Job $job)
    {
        $job->update(['status' => 'closed']);
        return back()->with('success', 'Job closed.');
    }

    public function bulkAction(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:jobs,id',
            'action' => ['required', Rule::in(['approve', 'close', 'delete'])],
        ]);

        $count = 0;
        foreach (Job::whereIn('id', $data['ids'])->get() as $job) {
            match ($data['action']) {
                'approve' => $job->update(['status' => 'active', 'approved_by' => auth()->id(), 'approved_at' => now(), 'published_at' => now()]),
                'close' => $job->update(['status' => 'closed']),
                'delete' => $job->delete(),
            };
            $count++;
        }
        return back()->with('success', "{$count} jobs updated.");
    }

    public function destroy(Job $job)
    {
        $job->delete();
        return redirect()->route('admin.jobs.index')->with('success', 'Job deleted.');
    }

    public function reports()
    {
        $reports = JobReport::with(['job.company', 'user'])->latest()->paginate(15);
        return view('admin.jobs.reports', compact('reports'));
    }

    public function resolveReport(Request $request, JobReport $report)
    {
        $request->validate(['status' => ['required', Rule::in(['resolved', 'dismissed'])]]);
        $report->update([
            'status' => $request->status,
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
        ]);
        return back()->with('success', 'Report ' . $request->status . '.');
    }
}
