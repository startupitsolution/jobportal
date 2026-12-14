<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\CompanyMember;
use App\Models\Interview;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobOffer;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentService;
use App\Services\NotificationService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployerController extends BaseApiController
{
    public function __construct(
        private SubscriptionService $subscription,
        private DocumentService $docs,
    ) {}

    // ── Dashboard ───────────────────────────────────────────────────
    public function dashboard(Request $request)
    {
        $company = $this->resolveCompany($request);
        $jobIds = $company->jobs()->pluck('id');

        return $this->ok([
            'stats' => [
                'active_jobs' => $company->jobs()->where('status', 'active')->count(),
                'total_applicants' => JobApplication::whereIn('job_id', $jobIds)->count(),
                'new_applicants' => JobApplication::whereIn('job_id', $jobIds)->where('status', 'applied')->count(),
                'interviews' => Interview::whereHas('application', fn ($q) => $q->whereIn('job_id', $jobIds))
                    ->where('status', 'scheduled')->where('scheduled_at', '>=', now())->count(),
                'hired' => JobApplication::whereIn('job_id', $jobIds)->where('status', 'hired')->count(),
            ],
            'recent_applicants' => JobApplication::with(['candidate:id,name,email,avatar', 'job:id,title'])
                ->whereIn('job_id', $jobIds)->latest()->take(8)->get(),
            'subscription' => $this->subscription->activeSubscription($request->user())?->load('plan'),
        ]);
    }

    // ── Company ─────────────────────────────────────────────────────
    public function company(Request $request)
    {
        return $this->ok(['company' => $this->resolveCompany($request)->load('industry', 'documents', 'members.user')]);
    }

    public function updateCompany(Request $request)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:200',
            'industry_id' => 'nullable|exists:industries,id',
            'description' => 'nullable|string|max:8000',
            'website' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'company_size' => 'nullable|string|max:30',
            'established_year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'headquarters' => 'nullable|string|max:150',
            'linkedin_url' => 'nullable|url|max:255',
        ]);
        $company = $this->resolveCompany($request);
        $company->update($data);
        return $this->ok(['company' => $company->fresh()], 'Company updated.');
    }

    public function updateLogo(Request $request)
    {
        $request->validate(['logo' => 'required|image|max:2048']);
        $company = $this->resolveCompany($request);
        $this->docs->deletePublic($company->logo);
        $path = $this->docs->storePublic($request->file('logo'), 'company-logos');
        $company->update(['logo' => $path]);
        return $this->ok(['logo' => asset('storage/' . $path)]);
    }

    public function submitVerification(Request $request)
    {
        $data = $request->validate([
            'registration_number' => 'required|string|max:50',
            'gst_number' => 'nullable|string|max:30',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'document_type' => 'required|in:registration,gst,id_proof,other',
        ]);
        $company = $this->resolveCompany($request);
        $company->update(['registration_number' => $data['registration_number'], 'gst_number' => $data['gst_number'] ?? null]);
        $doc = $this->docs->storeCompanyDocument($company->id, $request->file('document'), $data['document_type'], ucwords(str_replace('_', ' ', $data['document_type'])));
        $company->verification()->updateOrCreate(['company_id' => $company->id], [
            'status' => 'pending', 'submitted_at' => now(), 'company_document_id' => $doc->id,
        ]);
        $company->update(['verification_status' => 'pending']);
        return $this->ok(null, 'Verification submitted.');
    }

    // ── Jobs ────────────────────────────────────────────────────────
    public function jobs(Request $request)
    {
        $jobs = $this->resolveCompany($request)->jobs()
            ->withCount('applications')->with(['jobType', 'city'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(15);
        return $this->paginated($jobs, fn ($j) => PublicController::jobCard($j) + ['applications_count' => $j->applications_count, 'status' => $j->status]);
    }

    public function storeJob(Request $request)
    {
        $remaining = $this->subscription->remaining($request->user(), 'job_posts');
        if ($remaining !== null && $remaining <= 0) {
            return $this->fail('Job posting limit reached for your plan.', 403);
        }

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'responsibilities' => 'nullable|string',
            'job_category_id' => 'required|exists:job_categories,id',
            'job_type_id' => 'required|exists:job_types,id',
            'work_mode_id' => 'required|exists:work_modes,id',
            'experience_level_id' => 'nullable|exists:experience_levels,id',
            'qualification_id' => 'nullable|exists:qualifications,id',
            'city_id' => 'nullable|exists:cities,id',
            'location_text' => 'nullable|string|max:150',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|gte:salary_min',
            'salary_visible' => 'boolean',
            'vacancies' => 'required|integer|min:1',
            'application_deadline' => 'nullable|date|after:today',
            'is_remote' => 'boolean',
            'is_fresher_friendly' => 'boolean',
            'skills' => 'nullable|array',
            'skills.*' => 'exists:skills,id',
            'screening_questions' => 'nullable|array|max:20',
            'screening_questions.*.question' => 'required|string|max:500',
            'screening_questions.*.type' => 'required|in:text,textarea,yes_no,multiple_choice,number',
            'screening_questions.*.options' => 'nullable',
            'screening_questions.*.is_required' => 'nullable|boolean',
            'screening_questions.*.sort_order' => 'nullable|integer|min:0',
        ]);

        $autoApprove = (bool) \App\Models\Setting::get('auto_approve_jobs', false);
        $company = $this->resolveCompany($request);

        $job = DB::transaction(function () use ($data, $company, $request, $autoApprove) {
            $job = $company->jobs()->create($data + [
                'posted_by' => $request->user()->id,
                'status' => $autoApprove ? 'active' : 'pending',
                'published_at' => $autoApprove ? now() : null,
                'approved_at' => $autoApprove ? now() : null,
            ]);
            if (!empty($data['skills'])) {
                $job->skills()->sync(collect($data['skills'])->mapWithKeys(fn ($id) => [$id => ['is_required' => true]]));
            }
            $this->syncScreeningQuestions($job, $data['screening_questions'] ?? null);
            $this->subscription->recordUsage($request->user(), 'job_posts');
            return $job;
        });

        return $this->ok(['job' => $job], $autoApprove ? 'Job published.' : 'Job submitted for review.', 201);
    }

    public function jobShow(Request $request, Job $job)
    {
        $this->owns($request, $job);
        $job->load('skills', 'screeningQuestions');
        return $this->ok(['job' => $job]);
    }

    public function updateJob(Request $request, Job $job)
    {
        $this->owns($request, $job);

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:200',
            'description' => 'sometimes|required|string',
            'responsibilities' => 'nullable|string',
            'eligibility_criteria' => 'nullable|string',
            'job_category_id' => 'sometimes|required|exists:job_categories,id',
            'job_subcategory_id' => 'nullable|exists:job_subcategories,id',
            'industry_id' => 'nullable|exists:industries,id',
            'job_type_id' => 'sometimes|required|exists:job_types,id',
            'work_mode_id' => 'sometimes|required|exists:work_modes,id',
            'experience_level_id' => 'nullable|exists:experience_levels,id',
            'qualification_id' => 'nullable|exists:qualifications,id',
            'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id',
            'country_id' => 'nullable|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'city_id' => 'nullable|exists:cities,id',
            'location_text' => 'nullable|string|max:150',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0',
            'salary_visible' => 'boolean',
            'vacancies' => 'sometimes|required|integer|min:1',
            'application_deadline' => 'nullable|date',
            'is_remote' => 'boolean',
            'is_fresher_friendly' => 'boolean',
            'is_internship' => 'boolean',
            'skills' => 'nullable|array',
            'skills.*' => 'exists:skills,id',
            'screening_questions' => 'nullable|array|max:20',
            'screening_questions.*.question' => 'required|string|max:500',
            'screening_questions.*.type' => 'required|in:text,textarea,yes_no,multiple_choice,number',
            'screening_questions.*.options' => 'nullable',
            'screening_questions.*.is_required' => 'nullable|boolean',
            'screening_questions.*.sort_order' => 'nullable|integer|min:0',
        ]);

        $salaryMin = $data['salary_min'] ?? $job->salary_min;
        $salaryMax = $data['salary_max'] ?? $job->salary_max;
        if ($salaryMin !== null && $salaryMax !== null && (float) $salaryMax < (float) $salaryMin) {
            return $this->fail('Maximum salary must be greater than or equal to minimum salary.', 422);
        }

        $job->update(collect($data)->except('skills')->all());
        if ($request->has('skills')) {
            $job->skills()->sync(collect($request->input('skills', []))->mapWithKeys(fn ($id) => [$id => ['is_required' => true]]));
        }
        if ($request->has('screening_questions')) {
            $this->syncScreeningQuestions($job, $request->input('screening_questions'));
        }
        return $this->ok(['job' => $job->fresh()], 'Job updated.');
    }

    public function changeJobStatus(Request $request, Job $job)
    {
        $this->owns($request, $job);
        $request->validate(['status' => ['required', Rule::in(['active', 'paused', 'closed'])]]);
        $job->update(['status' => $request->status]);
        return $this->ok(['status' => $job->status], 'Status updated.');
    }

    public function deleteJob(Request $request, Job $job)
    {
        $this->owns($request, $job);
        $job->delete();
        return $this->ok(null, 'Job deleted.');
    }

    public function duplicateJob(Request $request, Job $job)
    {
        $this->owns($request, $job);
        $copy = DB::transaction(function () use ($job) {
            $copy = $job->replicate(['slug', 'views_count', 'applications_count', 'published_at', 'approved_at', 'approved_by']);
            $copy->title = $job->title . ' (Copy)';
            $copy->status = \App\Models\Setting::get('auto_approve_jobs', false) ? 'active' : 'pending';
            $copy->published_at = $copy->status === 'active' ? now() : null;
            $copy->push();

            $copy->skills()->sync($job->skills()->pluck('skills.id')->mapWithKeys(fn ($id) => [$id => ['is_required' => true]]));
            foreach ($job->screeningQuestions as $q) {
                $copy->screeningQuestions()->create($q->only(['question', 'type', 'options', 'is_required', 'sort_order']));
            }
            return $copy;
        });
        return $this->ok(['job' => $copy->fresh()], 'Job duplicated.', 201);
    }

    // ── Applicants ──────────────────────────────────────────────────
    public function applicants(Request $request)
    {
        $company = $this->resolveCompany($request);
        $apps = JobApplication::with(['candidate.candidateProfile', 'job:id,title'])
            ->whereHas('job', fn ($q) => $q->where('company_id', $company->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('job_id'), fn ($q) => $q->where('job_id', $request->job_id))
            ->latest()->paginate(15);

        return $this->paginated($apps, fn ($a) => [
            'id' => $a->id,
            'candidate' => $a->candidate ? [
                'id' => $a->candidate->id,
                'name' => $a->candidate->name,
                'headline' => $a->candidate->candidateProfile?->headline,
                'avatar' => $a->candidate->avatar ? asset('storage/' . $a->candidate->avatar) : null,
            ] : null,
            'job_title' => $a->job?->title,
            'status' => $a->status,
            'applied_at' => $a->applied_at?->toDateString(),
        ]);
    }

    public function applicantShow(Request $request, JobApplication $application)
    {
        $this->ownsApplication($request, $application);
        $application->load(['candidate.candidateProfile.experiences', 'candidate.candidateProfile.skills',
            'job', 'answers.question', 'notes.author', 'interviews', 'offers']);
        return $this->ok(['application' => $application]);
    }

    public function updateApplicationStatus(Request $request, JobApplication $application)
    {
        $this->ownsApplication($request, $application);
        $request->validate(['status' => ['required', Rule::in(['applied', 'in_review', 'shortlisted', 'interview_scheduled', 'assessment', 'offered', 'hired', 'rejected', 'withdrawn'])]]);
        $application->changeStatus($request->status, $request->user()->id);
        app(NotificationService::class)->send($application->candidate_id, 'application_status', [
            'job_title' => $application->job->title,
            'status' => str_replace('_', ' ', $request->status),
        ]);
        return $this->ok(['status' => $application->status]);
    }

    public function bulkUpdateApplicationStatus(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'integer|exists:job_applications,id',
            'status' => ['required', Rule::in(['applied', 'in_review', 'shortlisted', 'interview_scheduled', 'assessment', 'offered', 'hired', 'rejected', 'withdrawn'])],
        ]);

        $company = $this->resolveCompany($request);
        $applications = JobApplication::with('job')
            ->whereIn('id', $data['ids'])
            ->whereHas('job', fn ($q) => $q->where('company_id', $company->id))
            ->get();

        foreach ($applications as $application) {
            $application->changeStatus($data['status'], $request->user()->id);
            app(NotificationService::class)->send($application->candidate_id, 'application_status', [
                'job_title' => $application->job->title,
                'status' => str_replace('_', ' ', $data['status']),
            ]);
        }

        return $this->ok(['updated' => $applications->count()], 'Applicants updated.');
    }

    public function addNote(Request $request, JobApplication $application)
    {
        $this->ownsApplication($request, $application);
        $request->validate(['note' => 'required|string|max:3000']);
        $note = $application->notes()->create(['author_id' => $request->user()->id, 'note' => $request->note]);
        return $this->ok(['note' => $note], 'Note added.', 201);
    }

    // ── Interviews & offers ─────────────────────────────────────────
    public function scheduleInterview(Request $request)
    {
        $data = $request->validate([
            'application_id' => 'required|exists:job_applications,id',
            'type' => 'required|in:online,phone,in_person',
            'scheduled_at' => 'required|date|after:now',
            'duration_minutes' => 'nullable|integer|min:15|max:480',
            'location' => 'nullable|string|max:255',
            'meeting_link' => 'nullable|url|max:500',
            'interviewer_name' => 'nullable|string|max:150',
            'instructions' => 'nullable|string|max:2000',
        ]);

        $application = JobApplication::with('job')->findOrFail($data['application_id']);
        $this->ownsApplication($request, $application);

        $interview = $application->interviews()->create([
            'title' => 'Interview — ' . $application->job->title,
            'scheduled_by' => $request->user()->id,
            'scheduled_at' => $data['scheduled_at'],
            'type' => $data['type'],
            'location' => $data['location'] ?? null,
            'meeting_link' => $data['meeting_link'] ?? null,
            'interviewer_name' => $data['interviewer_name'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'status' => 'scheduled',
        ]);
        $application->changeStatus('interview_scheduled', $request->user()->id);

        return $this->ok(['interview' => $interview], 'Interview scheduled.', 201);
    }

    public function interviews(Request $request)
    {
        $interviews = Interview::with('application.job', 'application.candidate')
            ->whereHas('application.job', fn ($q) => $q->where('company_id', $this->resolveCompany($request)->id))
            ->orderByDesc('scheduled_at')->paginate(15);
        return $this->paginated($interviews);
    }

    public function sendOffer(Request $request)
    {
        $data = $request->validate([
            'application_id' => 'required|exists:job_applications,id',
            'designation' => 'required|string|max:150',
            'salary' => 'required|numeric|min:0',
            'salary_currency' => 'nullable|string|max:10',
            'salary_period' => 'nullable|in:monthly,yearly',
            'joining_date' => 'nullable|date',
            'employment_type' => 'nullable|string|max:50',
            'work_location' => 'nullable|string|max:255',
            'offer_letter' => 'nullable|string|max:10000',
        ]);
        $application = JobApplication::with('job')->findOrFail($data['application_id']);
        $this->ownsApplication($request, $application);

        $offer = $application->offers()->create([
            'designation' => $data['designation'],
            'salary' => $data['salary'],
            'salary_currency' => $data['salary_currency'] ?? 'INR',
            'salary_period' => $data['salary_period'] ?? 'yearly',
            'joining_date' => $data['joining_date'] ?? null,
            'employment_type' => $data['employment_type'] ?? null,
            'terms' => trim(($data['work_location'] ? 'Location: ' . $data['work_location'] . "\n" : '')
                . ($data['offer_letter'] ?? '')) ?: null,
            'status' => 'sent',
            'created_by' => $request->user()->id,
        ]);
        $application->changeStatus('offered', $request->user()->id);
        return $this->ok(['offer' => $offer], 'Offer sent.', 201);
    }

    public function offers(Request $request)
    {
        $offers = JobOffer::with('application.job', 'application.candidate')
            ->whereHas('application.job', fn ($q) => $q->where('company_id', $this->resolveCompany($request)->id))
            ->orderByDesc('created_at')->paginate(15);
        return $this->paginated($offers);
    }

    // ── Candidate search ────────────────────────────────────────────
    public function searchCandidates(Request $request)
    {
        $profiles = \App\Models\CandidateProfile::query()
            ->whereIn('profile_visibility', ['public', 'registered'])
            ->where('searchable', true)
            ->with('user:id,name,avatar', 'skills')
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->when($request->filled('q'), fn ($q) => $q->where('headline', 'like', '%' . $request->q . '%'))
            ->when($request->filled('skills'), fn ($q) => $q->whereHas('skills', fn ($s) => $s->whereIn('skills.id', (array) $request->skills)))
            ->when($request->filled('location'), fn ($q) => $q->where('current_location', 'like', '%' . $request->location . '%'))
            ->latest()->paginate(15);

        return $this->paginated($profiles, fn ($p) => [
            'id' => $p->user_id,
            'name' => $p->user?->name,
            'headline' => $p->headline,
            'location' => $p->current_location,
            'experience' => $p->total_experience_years . ' yrs',
            'skills' => $p->skills->pluck('name')->take(5),
            'avatar' => $p->user?->avatar ? asset('storage/' . $p->user->avatar) : null,
        ]);
    }

    public function candidateShow(Request $request, User $user)
    {
        $profile = $user->candidateProfile()->with('experiences', 'educations', 'skills')->firstOrFail();
        abort_unless(in_array($profile->profile_visibility, ['public', 'registered']), 404);
        $this->subscription->recordUsage($request->user(), 'candidate_profiles');
        $profile->profileViews()->create(['viewer_id' => $request->user()->id]);
        return $this->ok(['profile' => $profile, 'user' => $user->only('id', 'name', 'avatar')]);
    }

    public function saveCandidate(Request $request, User $user)
    {
        $this->resolveCompany($request)->savedCandidates()->syncWithoutDetaching([$user->id => ['saved_by' => $request->user()->id]]);
        return $this->ok(['saved' => true]);
    }

    public function unsaveCandidate(Request $request, User $user)
    {
        $this->resolveCompany($request)->savedCandidates()->detach($user->id);
        return $this->ok(['saved' => false]);
    }

    public function savedCandidates(Request $request)
    {
        $saved = $this->resolveCompany($request)->savedCandidates()
            ->with('candidateProfile.skills')
            ->latest('saved_candidates.created_at')
            ->paginate(15);

        return $this->paginated($saved, fn ($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'headline' => $u->candidateProfile?->headline,
            'location' => $u->candidateProfile?->current_location,
            'skills' => $u->candidateProfile?->skills->pluck('name')->take(5),
            'avatar' => $u->avatar ? asset('storage/' . $u->avatar) : null,
            'saved_at' => $u->pivot?->created_at?->toDateString(),
        ]);
    }

    // ── Talent pools ────────────────────────────────────────────────
    public function talentPools(Request $request)
    {
        $pools = $this->resolveCompany($request)->talentPools()
            ->with('members.user.candidateProfile')
            ->latest()->get();

        return $this->ok([
            'pools' => $pools->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'members_count' => $p->members->count(),
                'candidates' => $p->members->map(fn ($m) => [
                    'id' => $m->user?->id,
                    'name' => $m->user?->name,
                    'headline' => $m->user?->candidateProfile?->headline,
                    'avatar' => $m->user?->avatar ? asset('storage/' . $m->user->avatar) : null,
                ])->filter(fn ($c) => $c['id'] !== null)->values(),
            ]),
        ]);
    }

    public function storeTalentPool(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);
        $pool = $this->resolveCompany($request)->talentPools()->create($data);
        return $this->ok(['pool' => $pool], 'Talent pool created.', 201);
    }

    public function addTalentPoolCandidate(Request $request, \App\Models\TalentPool $pool, User $user)
    {
        abort_unless($pool->company_id === $this->resolveCompany($request)->id, 403);
        abort_unless($user->candidateProfile && in_array($user->candidateProfile->profile_visibility, ['public', 'registered']), 404);
        $pool->candidates()->syncWithoutDetaching([$user->id]);
        return $this->ok(['added' => true], 'Candidate added to pool.');
    }

    public function removeTalentPoolCandidate(Request $request, \App\Models\TalentPool $pool, User $user)
    {
        abort_unless($pool->company_id === $this->resolveCompany($request)->id, 403);
        $pool->candidates()->detach($user->id);
        return $this->ok(['added' => false], 'Candidate removed from pool.');
    }

    // ── Analytics & team ────────────────────────────────────────────
    public function analytics(Request $request)
    {
        $company = $this->resolveCompany($request);
        $jobIds = $company->jobs()->pluck('id');

        return $this->ok([
            'applications_by_day' => JobApplication::whereIn('job_id', $jobIds)
                ->where('applied_at', '>=', now()->subDays(30))
                ->selectRaw('DATE(applied_at) d, COUNT(*) c')->groupBy('d')->orderBy('d')->pluck('c', 'd'),
            'funnel' => JobApplication::whereIn('job_id', $jobIds)
                ->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
            'top_jobs' => $company->jobs()->withCount('applications')->orderByDesc('applications_count')->take(5)->get(['id', 'title', 'status']),
        ]);
    }

    public function team(Request $request)
    {
        return $this->ok($this->resolveCompany($request)->members()->with('user:id,name,email,avatar')->get());
    }

    public function inviteTeamMember(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'name' => 'required|string|max:150',
            'role' => 'required|in:admin,recruiter,viewer',
        ]);
        $company = $this->resolveCompany($request);

        $user = User::firstOrCreate(['email' => $data['email']], [
            'name' => $data['name'], 'password' => Hash::make(Str::random(12)),
            'user_type' => 'employer', 'status' => 'active',
        ]);
        $user->roles()->syncWithoutDetaching([Role::where('name', 'employer')->value('id')]);
        \App\Models\EmployerProfile::firstOrCreate(['user_id' => $user->id], ['company_id' => $company->id, 'is_owner' => false]);
        $company->members()->updateOrCreate(['user_id' => $user->id], ['role' => $data['role'], 'is_active' => true, 'joined_at' => now()]);

        return $this->ok(null, 'Team member added.', 201);
    }

    // ── Helpers ─────────────────────────────────────────────────────
    private function syncScreeningQuestions(Job $job, ?array $questions): void
    {
        $job->screeningQuestions()->delete();
        foreach (($questions ?? []) as $i => $q) {
            if (blank($q['question'] ?? null)) continue;
            $options = $q['options'] ?? null;
            if (is_array($options)) {
                $options = json_encode(array_values($options));
            } elseif (is_string($options) && trim($options) !== '') {
                $options = str_starts_with(ltrim($options), '[')
                    ? $options
                    : json_encode(array_values(array_filter(array_map('trim', explode(',', $options)))));
            } else {
                $options = null;
            }
            $job->screeningQuestions()->create([
                'question' => $q['question'],
                'type' => $q['type'] ?? 'text',
                'options' => $options,
                'is_required' => (bool) ($q['is_required'] ?? false),
                'sort_order' => $q['sort_order'] ?? $i,
            ]);
        }
    }

    private function resolveCompany(Request $request): \App\Models\Company
    {
        $company = $request->user()->company();
        abort_unless($company, 403, 'No company associated with this account.');
        return $company;
    }

    private function owns(Request $request, Job $job): void
    {
        abort_unless($job->company_id === $this->resolveCompany($request)->id, 403);
    }

    private function ownsApplication(Request $request, JobApplication $application): void
    {
        abort_unless($application->job->company_id === $this->resolveCompany($request)->id, 403);
    }
}
