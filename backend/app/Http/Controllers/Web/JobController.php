<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobReport;
use App\Models\JobType;
use App\Models\Skill;
use App\Models\WorkMode;
use App\Models\City;
use App\Services\JobSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JobController extends Controller
{
    public function __construct(private JobSearchService $search) {}

    public function index(Request $request)
    {
        $jobs = $this->search->search($request->all())->paginate(
            (int) \App\Models\Setting::get('jobs_per_page', 15)
        )->withQueryString();

        $activeJobs = fn ($q) => $q->where('status', 'active');
        $categoryCounts = Job::where('status', 'active')
            ->selectRaw('job_category_id, COUNT(*) as c')
            ->groupBy('job_category_id')->pluck('c', 'job_category_id');
        $workModeCounts = Job::where('status', 'active')
            ->selectRaw('work_mode_id, COUNT(*) as c')
            ->groupBy('work_mode_id')->pluck('c', 'work_mode_id');
        $experienceCounts = Job::where('status', 'active')
            ->selectRaw('experience_level_id, COUNT(*) as c')
            ->groupBy('experience_level_id')->pluck('c', 'experience_level_id');

        $pillCategories = JobCategory::where('is_active', true)
            ->withCount(['jobs' => $activeJobs])
            ->orderByDesc('jobs_count')
            ->whereHas('jobs', $activeJobs)
            ->take(8)->get();

        $featuredCompany = \App\Models\Company::where('status', 'active')
            ->where('is_featured', true)
            ->withCount(['jobs' => $activeJobs])
            ->orderByDesc('rating')
            ->first();

        $data = [
            'jobs' => $jobs,
            'categories' => JobCategory::where('is_active', true)->orderBy('name')->get(),
            'jobTypes' => JobType::where('is_active', true)->orderBy('sort_order')->get(),
            'workModes' => WorkMode::where('is_active', true)->orderBy('sort_order')->get(),
            'cities' => City::where('is_popular', true)->orderBy('name')->get(),
            'filters' => $request->all(),
            'total' => $jobs->total(),
            'savedJobIds' => auth()->check()
                ? auth()->user()->savedJobs()->pluck('job_id')->all()
                : [],
            'pillCategories' => $pillCategories,
            'featuredCompany' => $featuredCompany,
            'categoryCounts' => $categoryCounts,
            'workModeCounts' => $workModeCounts,
            'experienceCounts' => $experienceCounts,
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'html' => view('website.jobs.partials.list', $data)->render(),
                    'pagination' => $jobs->links()->render(),
                    'total' => $jobs->total(),
                ],
            ]);
        }

        return view('website.jobs.index', $data);
    }

    public function show(Job $job)
    {
        if (!in_array($job->status, ['active', 'paused']) && !$this->canPreview($job)) {
            abort(404);
        }

        $job->increment('views_count');
        $job->views()->create([
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
        ]);

        $job->load(['company.industry', 'skills', 'jobType', 'workMode', 'qualification',
            'experienceLevel', 'category', 'subcategory', 'industry', 'department', 'designation',
            'city.state', 'country', 'screeningQuestions']);

        $similarJobs = Job::with(['company', 'city', 'jobType', 'workMode', 'experienceLevel', 'skills'])
            ->published()
            ->where('id', '!=', $job->id)
            ->where(function ($q) use ($job) {
                $q->where('job_category_id', $job->job_category_id)
                  ->orWhere('company_id', $job->company_id)
                  ->orWhere('industry_id', $job->industry_id)
                  ->orWhere('city_id', $job->city_id)
                  ->orWhereHas('skills', fn ($s) => $s->whereIn('skills.id', $job->skills->pluck('id')));
            })
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->take(4)->get();

        $hasApplied = auth()->check() && $job->applications()->where('candidate_id', auth()->id())->exists();
        $isSaved = auth()->check() && auth()->user()->savedJobs()->where('job_id', $job->id)->exists();

        return view('website.jobs.show', compact('job', 'similarJobs', 'hasApplied', 'isSaved'));
    }

    public function remote(Request $request)
    {
        $request->merge(['is_remote' => 1]);
        return $this->index($request);
    }

    public function fresher(Request $request)
    {
        $request->merge(['fresher' => 1]);
        return $this->index($request);
    }

    public function internships(Request $request)
    {
        $request->merge(['internship' => 1]);
        return $this->index($request);
    }

    public function featured(Request $request)
    {
        $request->merge(['featured' => 1]);
        return $this->index($request);
    }

    public function highSalary(Request $request)
    {
        $request->merge(['min_salary' => 1000000, 'sort' => 'highest_salary']);
        return $this->index($request);
    }

    public function save(Job $job)
    {
        $this->authorize('interactAsCandidate');
        auth()->user()->savedJobs()->syncWithoutDetaching([$job->id]);
        return $this->respond('Job saved to your list.');
    }

    public function unsave(Job $job)
    {
        auth()->user()->savedJobs()->detach($job->id);
        return $this->respond('Job removed from saved list.');
    }

    public function apply(Request $request, Job $job)
    {
        $user = $request->user();

        if (!$user->isCandidate()) {
            return back()->with('error', 'Only job seekers can apply for jobs.');
        }

        if (!$job->is_open) {
            return back()->with('error', 'This job is no longer accepting applications.');
        }

        if ($job->applications()->where('candidate_id', $user->id)->exists()) {
            return back()->with('error', 'You have already applied for this job.');
        }

        $data = $request->validate([
            'resume_id' => ['nullable', 'exists:resumes,id'],
            'resume_document' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'expected_salary' => ['nullable', 'numeric', 'min:0'],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'string', 'max:2000'],
        ]);

        // Require at least one resume (uploaded or from profile)
        $resumeId = $data['resume_id'] ?? null;
        if (!$resumeId && $request->hasFile('resume_document')) {
            $docService = app(\App\Services\DocumentService::class);
            $doc = $docService->storeCandidateDocument($user, $request->file('resume_document'), 'resume');
            $resumeId = null; // document-based application
            session()->flash('uploaded_document_id', $doc->id);
        }

        if (!$resumeId && !$request->hasFile('resume_document')) {
            $primaryDoc = $user->candidateProfile?->documents()->where('type', 'resume')->where('is_primary', true)->first();
            if (!$primaryDoc && !$user->resumes()->exists()) {
                return back()->with('error', 'Please upload a resume or create one with our resume builder before applying.');
            }
        }

        DB::transaction(function () use ($job, $user, $data, $resumeId, $request) {
            $application = $job->applications()->create([
                'candidate_id' => $user->id,
                'resume_id' => $resumeId,
                'cover_letter' => $data['cover_letter'] ?? null,
                'expected_salary' => $data['expected_salary'] ?? null,
                'status' => 'applied',
                'applied_at' => now(),
            ]);

            foreach ($job->screeningQuestions as $question) {
                $answer = $data['answers'][$question->id] ?? null;
                if ($answer !== null) {
                    $application->answers()->create([
                        'job_screening_question_id' => $question->id,
                        'answer' => $answer,
                    ]);
                }
            }

            $job->increment('applications_count');
            event(new \App\Events\ApplicationSubmitted($application));
        });

        return redirect()->route('jobs.show', $job)
            ->with('success', 'Application submitted successfully! Track it from your dashboard.');
    }

    public function report(Request $request, Job $job)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:100'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        JobReport::firstOrCreate(
            ['job_id' => $job->id, 'user_id' => $request->user()->id],
            $data
        );

        return $this->respond('Report submitted. Our team will review it.');
    }

    private function canPreview(Job $job): bool
    {
        return auth()->check() && (
            auth()->user()->isAdmin() ||
            $job->posted_by === auth()->id() ||
            $job->company_id === auth()->user()->company()?->id
        );
    }

    private function respond(string $message)
    {
        return request()->expectsJson()
            ? response()->json(['success' => true, 'message' => $message])
            : back()->with('success', $message);
    }

    private function authorize(string $ability): void
    {
        if (!auth()->check() || !auth()->user()->isCandidate()) {
            abort(403, 'Login as a job seeker to perform this action.');
        }
    }
}
