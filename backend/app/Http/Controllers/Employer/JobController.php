<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\Department;
use App\Models\Designation;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobSubcategory;
use App\Models\JobType;
use App\Models\Qualification;
use App\Models\Skill;
use App\Models\State;
use App\Models\WorkMode;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JobController extends Controller
{
    public function __construct(private SubscriptionService $subscription) {}

    public function index(Request $request)
    {
        $company = $this->company();
        $jobs = $company->jobs()
            ->withCount('applications')
            ->with(['jobType', 'city', 'category'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%' . $request->q . '%'))
            ->latest()->paginate(10)->withQueryString();

        $counts = $company->jobs()->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')->pluck('cnt', 'status');

        return view('employer.jobs.index', compact('jobs', 'counts'));
    }

    public function create()
    {
        $company = $this->company();

        // Quota check
        $remaining = $this->subscription->remaining(auth()->user(), 'job_posts');
        if ($remaining !== null && $remaining <= 0) {
            return redirect()->route('employer.subscription.index')
                ->with('error', 'Job posting limit reached for your plan. Upgrade to post more jobs.');
        }

        return view('employer.jobs.form', [
            'job' => new Job(['salary_currency' => 'INR', 'salary_period' => 'yearly', 'salary_visible' => true, 'vacancies' => 1]),
            'formData' => $this->formData(),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $company = $this->company();

        $remaining = $this->subscription->remaining(auth()->user(), 'job_posts');
        if ($remaining !== null && $remaining <= 0) {
            return back()->with('error', 'Job posting limit reached. Upgrade your plan.');
        }

        $autoApprove = (bool) \App\Models\Setting::get('auto_approve_jobs', false);
        $data['status'] = $autoApprove ? 'active' : 'pending';
        $data['published_at'] = $autoApprove ? now() : null;
        if ($autoApprove) {
            $data['approved_at'] = now();
        }

        DB::transaction(function () use ($data, $company, $request) {
            $job = $company->jobs()->create($data + ['posted_by' => auth()->id()]);
            $this->syncExtras($job, $request);
            $this->subscription->recordUsage(auth()->user(), 'job_posts');
        });

        $msg = $autoApprove
            ? 'Job posted and live now.'
            : 'Job submitted for review. It will go live after admin approval.';

        return redirect()->route('employer.jobs.index')->with('success', $msg);
    }

    public function show(Job $job)
    {
        $this->owns($job);
        $job->load(['skills', 'jobType', 'workMode', 'category', 'city', 'screeningQuestions',
            'applications.candidate.candidateProfile']);
        return view('employer.jobs.show', compact('job'));
    }

    public function edit(Job $job)
    {
        $this->owns($job);
        $job->load(['skills', 'screeningQuestions']);
        return view('employer.jobs.form', [
            'job' => $job,
            'formData' => $this->formData(),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Job $job)
    {
        $this->owns($job);
        $data = $this->validated($request);

        DB::transaction(function () use ($job, $data, $request) {
            $job->update($data);
            $this->syncExtras($job, $request);
        });

        return redirect()->route('employer.jobs.show', $job)->with('success', 'Job updated.');
    }

    public function changeStatus(Request $request, Job $job)
    {
        $this->owns($job);
        $request->validate(['status' => ['required', Rule::in(['active', 'paused', 'closed'])]]);

        abort_if($job->status === 'pending', 422, 'Job is awaiting admin approval.');

        $job->update(['status' => $request->status]);
        return back()->with('success', 'Job status updated to ' . $request->status . '.');
    }

    public function duplicate(Job $job)
    {
        $this->owns($job);
        $copy = $job->replicate(['slug', 'views_count', 'applications_count', 'published_at', 'approved_at', 'approved_by']);
        $copy->title = $job->title . ' (Copy)';
        $copy->status = \App\Models\Setting::get('auto_approve_jobs', false) ? 'active' : 'pending';
        $copy->published_at = $copy->status === 'active' ? now() : null;
        $copy->push();

        $copy->skills()->sync($job->skills()->pluck('skills.id')->mapWithKeys(fn ($id) => [$id => ['is_required' => true]]));
        foreach ($job->screeningQuestions as $q) {
            $copy->screeningQuestions()->create($q->only(['question', 'type', 'options', 'is_required', 'sort_order']));
        }

        return redirect()->route('employer.jobs.edit', $copy)->with('success', 'Job duplicated.');
    }

    public function destroy(Job $job)
    {
        $this->owns($job);
        $job->delete();
        return back()->with('success', 'Job deleted.');
    }

    public function applications(Job $job)
    {
        $this->owns($job);
        $applications = $job->applications()
            ->with(['candidate.candidateProfile', 'resume'])
            ->latest()->paginate(15);

        return view('employer.applicants.index', [
            'applications' => $applications,
            'job' => $job,
            'counts' => $job->applications()->selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status'),
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'responsibilities' => 'nullable|string',
            'eligibility_criteria' => 'nullable|string',
            'benefits' => 'nullable|array',
            'job_category_id' => 'required|exists:job_categories,id',
            'job_subcategory_id' => 'nullable|exists:job_subcategories,id',
            'industry_id' => 'nullable|exists:industries,id',
            'job_type_id' => 'required|exists:job_types,id',
            'work_mode_id' => 'required|exists:work_modes,id',
            'qualification_id' => 'nullable|exists:qualifications,id',
            'experience_level_id' => 'nullable|exists:experience_levels,id',
            'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'city_id' => 'nullable|exists:cities,id',
            'location_text' => 'nullable|string|max:150',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|gte:salary_min',
            'salary_currency' => 'nullable|string|max:10',
            'salary_period' => 'nullable|in:hourly,monthly,yearly',
            'salary_visible' => 'boolean',
            'vacancies' => 'required|integer|min:1|max:500',
            'application_deadline' => 'nullable|date|after:today',
            'is_remote' => 'boolean',
            'is_fresher_friendly' => 'boolean',
            'is_internship' => 'boolean',
        ]);
    }

    private function syncExtras(Job $job, Request $request): void
    {
        if ($request->has('skills')) {
            $ids = collect($request->input('skills', []))
                ->mapWithKeys(fn ($id) => [(int) $id => ['is_required' => true]]);
            $job->skills()->sync($ids);
        }

        if ($request->has('questions')) {
            $job->screeningQuestions()->delete();
            foreach ((array) $request->input('questions', []) as $i => $q) {
                if (!empty($q['question'])) {
                    $job->screeningQuestions()->create([
                        'question' => $q['question'],
                        'type' => $q['type'] ?? 'text',
                        'options' => !empty($q['options']) ? json_encode(explode(',', $q['options'])) : null,
                        'is_required' => !empty($q['required']),
                        'sort_order' => $i,
                    ]);
                }
            }
        }
    }

    private function formData(): array
    {
        return [
            'categories' => JobCategory::where('is_active', true)->orderBy('name')->get(),
            'subcategories' => JobSubcategory::where('is_active', true)->orderBy('name')->get(),
            'industries' => Industry::where('is_active', true)->orderBy('name')->get(),
            'jobTypes' => JobType::where('is_active', true)->orderBy('sort_order')->get(),
            'workModes' => WorkMode::where('is_active', true)->orderBy('sort_order')->get(),
            'qualifications' => Qualification::where('is_active', true)->orderBy('sort_order')->get(),
            'experienceLevels' => ExperienceLevel::where('is_active', true)->orderBy('sort_order')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('is_active', true)->orderBy('name')->get(),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
            'states' => State::where('is_active', true)->orderBy('name')->get(),
            'cities' => City::where('is_active', true)->orderBy('name')->get(),
            'skills' => Skill::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function company(): \App\Models\Company
    {
        $company = auth()->user()->company();
        abort_unless($company, 404, 'No company is associated with your account.');
        return $company;
    }

    private function owns(Job $job): void
    {
        abort_unless($job->company_id === $this->company()->id, 403);
    }
}
