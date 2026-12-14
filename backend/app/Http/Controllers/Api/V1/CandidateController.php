<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Company;
use App\Models\CompanyReview;
use App\Models\Job;
use App\Models\JobAlert;
use App\Models\JobApplication;
use App\Models\JobReport;
use App\Models\Resume;
use App\Models\ResumeTemplate;
use App\Services\DocumentService;
use App\Services\ResumeBuilderService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CandidateController extends BaseApiController
{
    public function __construct(
        private DocumentService $docs,
        private ResumeBuilderService $builder,
        private SubscriptionService $subscription,
    ) {}

    // ── Dashboard ───────────────────────────────────────────────────
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $profile = $user->candidateProfile;
        $profile?->recalculateCompletion();

        $recommended = Job::with(['company', 'jobType', 'city', 'skills'])
            ->published()
            ->when($profile?->skills()->exists(), fn ($q) => $q->whereHas('skills',
                fn ($s) => $s->whereIn('skills.id', $profile->skills()->pluck('skills.id'))))
            ->inRandomOrder()->take(10)->get()
            ->map(fn ($j) => PublicController::jobCard($j));

        return $this->ok([
            'stats' => [
                'applications' => $user->applications()->count(),
                'in_progress' => $user->applications()->whereIn('status', ['in_review', 'shortlisted', 'interview_scheduled', 'assessment', 'offered'])->count(),
                'interviews' => \App\Models\Interview::whereHas('application', fn ($q) => $q->where('candidate_id', $user->id))
                    ->where('status', 'scheduled')->where('scheduled_at', '>=', now())->count(),
                'offers' => $user->applications()->where('status', 'offered')->count(),
                'saved_jobs' => $user->savedJobs()->count(),
                'profile_completion' => $profile?->profile_completion ?? 0,
                'profile_views' => $profile?->profileViews()->count() ?? 0,
            ],
            'recent_applications' => $user->applications()->with('job.company')->latest()->take(5)->get()
                ->map(fn ($a) => $this->applicationCard($a)),
            'recommended_jobs' => $recommended,
        ]);
    }

    // ── Profile ─────────────────────────────────────────────────────
    public function profile(Request $request)
    {
        $user = $request->user();
        $profile = $user->candidateProfile()->with([
            'experiences', 'educations', 'skills', 'projects', 'certifications', 'languages', 'documents', 'preferences',
        ])->firstOrFail();

        return $this->ok(['profile' => $profile, 'user' => $user->only('id', 'name', 'email', 'phone', 'avatar')]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'headline' => 'nullable|string|max:150',
            'about' => 'nullable|string|max:5000',
            'career_objective' => 'nullable|string|max:3000',
            'current_location' => 'nullable|string|max:150',
            'preferred_locations' => 'nullable|array',
            'preferred_locations.*' => 'string|max:120',
            'total_experience_years' => 'nullable|integer|min:0|max:50',
            'expected_salary' => 'nullable|numeric|min:0',
            'current_salary' => 'nullable|numeric|min:0',
            'salary_currency' => 'nullable|string|max:10',
            'notice_period' => 'nullable|string|max:50',
            'preferred_work_mode' => 'nullable|in:on-site,remote,hybrid',
            'open_to_work' => 'boolean',
            'linkedin_url' => 'nullable|url|max:255',
            'github_url' => 'nullable|url|max:255',
            'portfolio_url' => 'nullable|url|max:255',
        ]);

        $profile = $request->user()->candidateProfile()->firstOrCreate([]);
        $profile->update($data);
        $profile->recalculateCompletion();

        return $this->ok(['profile' => $profile->fresh()], 'Profile updated.');
    }

    public function updateAvatar(Request $request)
    {
        $request->validate(['avatar' => 'required|image|max:2048']);
        $path = $request->file('avatar')->store('avatars', 'public');
        $request->user()->update(['avatar' => $path]);
        return $this->ok(['avatar' => asset('storage/' . $path)]);
    }

    public function addExperience(Request $request)
    {
        $data = $request->validate([
            'job_title' => 'required|string|max:150',
            'company_name' => 'required|string|max:150',
            'location' => 'nullable|string|max:150',
            'employment_type' => 'nullable|string|max:80',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_current' => 'boolean',
            'description' => 'nullable|string|max:3000',
        ]);
        $exp = $request->user()->candidateProfile->experiences()->create($data);
        $request->user()->candidateProfile->recalculateCompletion();
        return $this->ok(['experience' => $exp], 'Experience added.', 201);
    }

    public function deleteExperience(Request $request, int $id)
    {
        $request->user()->candidateProfile->experiences()->where('id', $id)->delete();
        return $this->ok(null, 'Experience removed.');
    }

    public function addEducation(Request $request)
    {
        $data = $request->validate([
            'degree' => 'required|string|max:150',
            'institution' => 'required|string|max:150',
            'field_of_study' => 'nullable|string|max:150',
            'start_year' => 'nullable|integer',
            'end_year' => 'nullable|integer',
            'grade' => 'nullable|string|max:50',
        ]);
        $edu = $request->user()->candidateProfile->educations()->create($data);
        return $this->ok(['education' => $edu], 'Education added.', 201);
    }

    public function deleteEducation(Request $request, int $id)
    {
        $request->user()->candidateProfile->educations()->where('id', $id)->delete();
        return $this->ok(null, 'Education removed.');
    }

    public function updateSkills(Request $request)
    {
        $data = $request->validate([
            'skills' => 'required|array',
            'skills.*.id' => 'required|exists:skills,id',
            'skills.*.proficiency' => 'nullable|in:beginner,intermediate,advanced,expert',
        ]);
        $sync = collect($data['skills'])->mapWithKeys(fn ($s) => [$s['id'] => ['proficiency' => $s['proficiency'] ?? 'intermediate']]);
        $request->user()->candidateProfile->skills()->sync($sync);
        return $this->ok(null, 'Skills updated.');
    }

    public function updatePrivacy(Request $request)
    {
        $data = $request->validate([
            'profile_visibility' => 'required|in:public,registered,recruiters,private',
            'show_contact' => 'boolean',
            'show_resume' => 'boolean',
            'searchable' => 'boolean',
        ]);
        $profile = $request->user()->candidateProfile;
        $profile->update($data);
        return $this->ok(['profile' => $profile->fresh()], 'Privacy updated.');
    }

    public function updateExperience(Request $request, int $id)
    {
        $experience = $request->user()->candidateProfile->experiences()->findOrFail($id);
        $data = $request->validate([
            'job_title' => 'sometimes|required|string|max:150',
            'company_name' => 'sometimes|required|string|max:150',
            'location' => 'nullable|string|max:150',
            'employment_type' => 'nullable|string|max:80',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'nullable|date',
            'is_current' => 'boolean',
            'description' => 'nullable|string|max:3000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        if (($data['is_current'] ?? $experience->is_current) && array_key_exists('end_date', $data)) {
            $data['end_date'] = null;
        }
        $experience->update($data);
        $request->user()->candidateProfile->recalculateCompletion();
        return $this->ok(['experience' => $experience->fresh()], 'Experience updated.');
    }

    public function updateEducation(Request $request, int $id)
    {
        $education = $request->user()->candidateProfile->educations()->findOrFail($id);
        $data = $request->validate([
            'degree' => 'sometimes|required|string|max:150',
            'institution' => 'sometimes|required|string|max:150',
            'field_of_study' => 'nullable|string|max:150',
            'grade' => 'nullable|string|max:50',
            'start_year' => 'nullable|integer|min:1950|max:' . date('Y'),
            'end_year' => 'nullable|integer|min:1950|max:' . (date('Y') + 10),
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $education->update($data);
        $request->user()->candidateProfile->recalculateCompletion();
        return $this->ok(['education' => $education->fresh()], 'Education updated.');
    }

    public function storeProfileEntry(Request $request, string $relation)
    {
        $this->guardProfileRelation($relation);
        $data = $request->validate($this->profileEntryRules($relation));
        $item = $request->user()->candidateProfile->{$relation}()->create($data);
        $request->user()->candidateProfile->recalculateCompletion();
        return $this->ok(['item' => $item], ucfirst(rtrim($relation, 's')) . ' added.', 201);
    }

    public function updateProfileEntry(Request $request, string $relation, int $id)
    {
        $this->guardProfileRelation($relation);
        $item = $request->user()->candidateProfile->{$relation}()->findOrFail($id);
        $data = $request->validate($this->profileEntryRules($relation));
        $item->update($data);
        $request->user()->candidateProfile->recalculateCompletion();
        return $this->ok(['item' => $item->fresh()], ucfirst(rtrim($relation, 's')) . ' updated.');
    }

    public function deleteProfileEntry(Request $request, string $relation, int $id)
    {
        $this->guardProfileRelation($relation);
        $request->user()->candidateProfile->{$relation}()->where('id', $id)->delete();
        $request->user()->candidateProfile->recalculateCompletion();
        return $this->ok(null, ucfirst(rtrim($relation, 's')) . ' removed.');
    }

    public function updatePreferences(Request $request)
    {
        $data = $request->validate([
            'job_types' => 'nullable|array',
            'job_types.*' => 'exists:job_types,id',
            'work_modes' => 'nullable|array',
            'work_modes.*' => 'exists:work_modes,id',
            'preferred_categories' => 'nullable|array',
            'preferred_categories.*' => 'exists:job_categories,id',
            'preferred_industries' => 'nullable|array',
            'preferred_industries.*' => 'exists:industries,id',
            'email_job_alerts' => 'boolean',
            'push_notifications' => 'boolean',
            'alert_frequency' => 'nullable|in:daily,weekly,instant',
        ]);

        $profile = $request->user()->candidateProfile;
        $prefs = $profile->preferences;
        if ($prefs) {
            $prefs->update($data);
        } else {
            $prefs = $profile->preferences()->create($data);
        }
        return $this->ok(['preferences' => $prefs->fresh()], 'Preferences updated.');
    }

    private function guardProfileRelation(string $relation): void
    {
        abort_unless(in_array($relation, ['projects', 'certifications', 'languages'], true), 404);
    }

    private function profileEntryRules(string $relation): array
    {
        return match ($relation) {
            'projects' => [
                'title' => 'required|string|max:150',
                'description' => 'nullable|string|max:5000',
                'project_url' => 'nullable|url|max:255',
                'technologies' => 'nullable|string|max:1000',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'sort_order' => 'nullable|integer|min:0',
            ],
            'certifications' => [
                'name' => 'required|string|max:150',
                'issuing_organization' => 'nullable|string|max:150',
                'credential_id' => 'nullable|string|max:100',
                'credential_url' => 'nullable|url|max:255',
                'issue_date' => 'nullable|date',
                'expiry_date' => 'nullable|date|after_or_equal:issue_date',
            ],
            'languages' => [
                'language' => 'required|string|max:80',
                'proficiency' => 'nullable|in:beginner,intermediate,advanced,expert',
            ],
            default => [],
        };
    }

    // ── Resumes ─────────────────────────────────────────────────────
    public function resumes(Request $request)
    {
        return $this->ok([
            'resumes' => $request->user()->resumes()->with('template:id,name,slug,is_premium')->latest()->get(),
            'documents' => $request->user()->candidateProfile?->documents()->latest()->get() ?? [],
        ]);
    }

    public function resumeShow(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === $request->user()->id, 403);
        return $this->ok(['resume' => $resume->load('template:id,name,slug,category,is_premium,is_ats_friendly,preview_image')]);
    }

    public function storeResume(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'template_slug' => 'nullable|string',
            'content' => 'nullable|array',
            'theme' => 'nullable|array',
        ]);

        $template = ResumeTemplate::where('is_active', true)
            ->where('slug', $data['template_slug'] ?? 'modern')->firstOrFail();

        if ($template->is_premium && !$this->subscription->hasFeature($request->user(), 'resume_templates_premium')) {
            return $this->fail('This template requires a Premium plan.', 403);
        }

        $resume = $this->builder->createFromTemplate($request->user(), $template);
        $content = $data['content'] ?? $resume->content ?? [];
        $theme = $data['theme'] ?? [];
        if (!empty($data['content']) || !empty($theme)) {
            $this->builder->updateContent($resume, $content, $theme);
        }
        $resume->update(['title' => $data['title']]);

        return $this->ok(['resume' => $resume->fresh()], 'Resume created.', 201);
    }

    public function updateResume(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === $request->user()->id, 403);
        $request->validate([
            'content' => 'required|array',
            'title' => 'nullable|string|max:150',
            'theme' => 'nullable|array',
        ]);
        $this->builder->updateContent($resume, $request->input('content'), $request->input('theme', []));
        if ($request->filled('title')) $resume->update(['title' => $request->title]);
        return $this->ok(['resume' => $resume->fresh()], 'Resume saved.');
    }

    public function deleteResume(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === $request->user()->id, 403);
        $resume->delete();
        return $this->ok(null, 'Resume deleted.');
    }

    public function downloadResume(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === $request->user()->id, 403);

        $remaining = $this->subscription->remaining($request->user(), 'resume_downloads');
        if ($remaining !== null && $remaining <= 0) {
            return $this->fail('Download limit reached. Upgrade to Premium for unlimited downloads.', 403);
        }

        $this->subscription->recordUsage($request->user(), 'resume_downloads');
        $resume->downloads()->create(['user_id' => $request->user()->id]);

        $html = $this->builder->renderHtml($resume);
        return app(\App\Services\PdfService::class)->fromHtml($html, $resume->title . '.pdf');
    }

    public function uploadDocument(Request $request)
    {
        $request->validate([
            'document' => 'required|file|mimes:pdf,doc,docx|max:5120',
            'type' => 'nullable|in:resume,cover_letter,certificate,portfolio,other',
        ]);
        $doc = $this->docs->storeCandidateDocument($request->user(), $request->file('document'), $request->input('type', 'resume'));
        return $this->ok(['document' => $doc], 'Document uploaded.', 201);
    }

    public function resumeTemplates(Request $request)
    {
        return $this->ok(ResumeTemplate::where('is_active', true)->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'category', 'is_premium', 'is_ats_friendly', 'preview_image']));
    }

    // ── Applications ────────────────────────────────────────────────
    public function applications(Request $request)
    {
        $apps = $request->user()->applications()
            ->with('job.company')->latest()->paginate(15);
        return $this->paginated($apps, fn ($a) => $this->applicationCard($a));
    }

    public function applicationShow(Request $request, JobApplication $application)
    {
        abort_unless($application->candidate_id === $request->user()->id, 403);
        $application->load(['job.company', 'job.jobType', 'statusHistories', 'interviews', 'offers', 'answers.question']);
        return $this->ok(['application' => $application]);
    }

    public function withdraw(Request $request, JobApplication $application)
    {
        abort_unless($application->candidate_id === $request->user()->id, 403);
        abort_unless(in_array($application->status, ['applied', 'in_review']), 422);
        $application->changeStatus('withdrawn', $request->user()->id);
        return $this->ok(null, 'Application withdrawn.');
    }

    // ── Job interactions ────────────────────────────────────────────
    public function apply(Request $request, Job $job)
    {
        $user = $request->user();
        if (!$user->isCandidate()) return $this->fail('Only candidates can apply.', 403);
        if (!$job->is_open) return $this->fail('This job is no longer accepting applications.', 422);
        if ($job->applications()->where('candidate_id', $user->id)->exists()) {
            return $this->fail('Already applied.', 409);
        }

        $data = $request->validate([
            'resume_id' => 'nullable|exists:resumes,id',
            'resume_document' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'cover_letter' => 'nullable|string|max:5000',
            'expected_salary' => 'nullable|numeric|min:0',
            'answers' => 'nullable|array',
        ]);

        if ($request->hasFile('resume_document')) {
            $this->docs->storeCandidateDocument($user, $request->file('resume_document'), 'resume');
        }

        $application = DB::transaction(function () use ($job, $user, $data) {
            $app = $job->applications()->create([
                'candidate_id' => $user->id,
                'resume_id' => $data['resume_id'] ?? null,
                'cover_letter' => $data['cover_letter'] ?? null,
                'expected_salary' => $data['expected_salary'] ?? null,
                'status' => 'applied',
                'applied_at' => now(),
            ]);
            foreach ($job->screeningQuestions as $question) {
                $answer = $data['answers'][$question->id] ?? null;
                if ($answer !== null) {
                    $app->answers()->create(['job_screening_question_id' => $question->id, 'answer' => is_array($answer) ? json_encode($answer) : (string) $answer]);
                }
            }
            $job->increment('applications_count');
            return $app;
        });

        return $this->ok(['application' => $application], 'Application submitted.', 201);
    }

    public function saveJob(Request $request, Job $job)
    {
        $request->user()->savedJobs()->syncWithoutDetaching([$job->id]);
        return $this->ok(['saved' => true], 'Job saved.');
    }

    public function unsaveJob(Request $request, Job $job)
    {
        $request->user()->savedJobs()->detach($job->id);
        return $this->ok(['saved' => false], 'Job removed.');
    }

    public function reportJob(Request $request, Job $job)
    {
        $data = $request->validate(['reason' => 'required|string|max:100', 'details' => 'nullable|string|max:2000']);
        JobReport::firstOrCreate(['job_id' => $job->id, 'user_id' => $request->user()->id], $data);
        return $this->ok(null, 'Report submitted.');
    }

    public function followCompany(Request $request, Company $company)
    {
        $request->user()->followedCompanies()->syncWithoutDetaching([$company->id]);
        return $this->ok(['following' => true], 'Following company.');
    }

    public function unfollowCompany(Request $request, Company $company)
    {
        $request->user()->followedCompanies()->detach($company->id);
        return $this->ok(['following' => false], 'Unfollowed.');
    }

    public function reviewCompany(Request $request, Company $company)
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'required|string|max:150',
            'review' => 'required|string|max:3000',
            'pros' => 'nullable|string|max:1000',
            'cons' => 'nullable|string|max:1000',
            'is_anonymous' => 'boolean',
        ]);
        CompanyReview::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $request->user()->id],
            $data + ['status' => 'pending']
        );
        return $this->ok(null, 'Review submitted for moderation.', 201);
    }

    // ── Lists ───────────────────────────────────────────────────────
    public function savedJobs(Request $request)
    {
        $jobs = $request->user()->savedJobs()->with(['company', 'jobType', 'city'])->paginate(15);
        return $this->paginated($jobs, fn ($j) => PublicController::jobCard($j));
    }

    public function followedCompanies(Request $request)
    {
        $companies = $request->user()->followedCompanies()->with('industry')->paginate(15);
        return $this->paginated($companies, fn ($c) => PublicController::companyCard($c));
    }

    public function interviews(Request $request)
    {
        $interviews = \App\Models\Interview::with('application.job.company')
            ->whereHas('application', fn ($q) => $q->where('candidate_id', $request->user()->id))
            ->orderByDesc('scheduled_at')->paginate(15);
        return $this->paginated($interviews);
    }

    public function offers(Request $request)
    {
        $offers = \App\Models\JobOffer::with('application.job.company')
            ->whereHas('application', fn ($q) => $q->where('candidate_id', $request->user()->id))
            ->orderByDesc('created_at')->paginate(15);
        return $this->paginated($offers);
    }

    public function respondOffer(Request $request, \App\Models\JobOffer $offer)
    {
        abort_unless($offer->application->candidate_id === $request->user()->id, 403);
        abort_unless($offer->status === 'sent', 422);

        $data = $request->validate(['action' => 'required|in:accept,decline', 'note' => 'nullable|string|max:1000']);
        $offer->update([
            'status' => $data['action'] === 'accept' ? 'accepted' : 'declined',
            'responded_at' => now(),
            'candidate_note' => $data['note'] ?? null,
        ]);
        if ($data['action'] === 'accept') {
            $offer->application->changeStatus('hired', $request->user()->id);
        }
        return $this->ok(null, 'Offer ' . $data['action'] . 'ed.');
    }

    public function jobAlerts(Request $request)
    {
        return $this->ok($request->user()->jobAlerts()->latest()->get());
    }

    public function storeJobAlert(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'keywords' => 'nullable|string|max:255',
            'job_category_id' => 'nullable|exists:job_categories,id',
            'location' => 'nullable|string|max:150',
            'frequency' => 'required|in:daily,weekly,instant',
            'min_salary' => 'nullable|numeric|min:0',
        ]);
        $alert = $request->user()->jobAlerts()->create($data + ['is_active' => true]);
        return $this->ok(['alert' => $alert], 'Alert created.', 201);
    }

    public function deleteJobAlert(Request $request, JobAlert $alert)
    {
        abort_unless($alert->user_id === $request->user()->id, 403);
        $alert->delete();
        return $this->ok(null, 'Alert deleted.');
    }

    private function applicationCard(JobApplication $a): array
    {
        return [
            'id' => $a->id,
            'job' => $a->job ? [
                'id' => $a->job->id, 'title' => $a->job->title,
                'company' => $a->job->company?->name,
                'logo' => $a->job->company?->logo ? asset('storage/' . $a->job->company->logo) : null,
            ] : null,
            'status' => $a->status,
            'applied_at' => $a->applied_at?->toDateString(),
        ];
    }
}
