<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Company;
use App\Models\CompanyReview;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Payment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminApiController extends BaseApiController
{
    public function dashboard(Request $request)
    {
        $this->guard($request);

        return $this->ok([
            'stats' => [
                'users' => User::count(),
                'candidates' => User::where('user_type', 'candidate')->count(),
                'employers' => User::where('user_type', 'employer')->count(),
                'new_users_today' => User::whereDate('created_at', today())->count(),
                'jobs' => Job::count(),
                'active_jobs' => Job::where('status', 'active')->count(),
                'pending_jobs' => Job::where('status', 'pending')->count(),
                'companies' => Company::count(),
                'pending_companies' => Company::where('verification_status', 'pending')->count(),
                'applications' => JobApplication::count(),
                'applications_today' => JobApplication::whereDate('applied_at', today())->count(),
                'revenue' => (float) Payment::where('status', 'paid')->sum('amount'),
                'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
                'pending_reviews' => CompanyReview::where('status', 'pending')->count(),
            ],
            'pending_jobs' => Job::with('company:id,name')->where('status', 'pending')->latest()->take(5)->get()
                ->map(fn ($j) => [
                    'id' => $j->id, 'title' => $j->title, 'slug' => $j->slug,
                    'company' => $j->company?->name, 'created_at' => $j->created_at?->toDateString(),
                ]),
            'pending_companies' => Company::where('verification_status', 'pending')->latest()->take(5)->get(['id', 'name', 'slug', 'verification_status', 'created_at']),
        ]);
    }

    public function jobs(Request $request)
    {
        $this->guard($request);
        $jobs = Job::with(['company:id,name', 'postedBy:id,name'])
            ->withCount('applications')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%' . $request->q . '%'))
            ->latest()->paginate(min((int) $request->query('per_page', 15), 50));

        return $this->paginated($jobs, fn ($j) => [
            'id' => $j->id,
            'title' => $j->title,
            'slug' => $j->slug,
            'status' => $j->status,
            'company' => $j->company?->name,
            'posted_by' => $j->postedBy?->name,
            'applications_count' => $j->applications_count,
            'is_featured' => (bool) $j->is_featured,
            'created_at' => $j->created_at?->toDateString(),
        ]);
    }

    public function approveJob(Request $request, Job $job)
    {
        $this->guard($request);
        $job->update([
            'status' => 'active',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'published_at' => now(),
            'rejection_reason' => null,
        ]);
        app(NotificationService::class)->send($job->posted_by, 'job_approved', [
            'job_title' => $job->title,
            'action_url' => '/employer/jobs/' . $job->id,
        ]);
        return $this->ok(['job' => $job->fresh()], 'Job approved.');
    }

    public function rejectJob(Request $request, Job $job)
    {
        $this->guard($request);
        $data = $request->validate(['reason' => 'required|string|max:500']);
        $job->update(['status' => 'rejected', 'rejection_reason' => $data['reason']]);
        return $this->ok(['job' => $job->fresh()], 'Job rejected.');
    }

    public function companies(Request $request)
    {
        $this->guard($request);
        $companies = Company::with('industry:id,name')
            ->withCount('jobs')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('verification_status'), fn ($q) => $q->where('verification_status', $request->verification_status))
            ->latest()->paginate(min((int) $request->query('per_page', 15), 50));

        return $this->paginated($companies, fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'status' => $c->status,
            'verification_status' => $c->verification_status,
            'industry' => $c->industry?->name,
            'jobs_count' => $c->jobs_count,
            'created_at' => $c->created_at?->toDateString(),
        ]);
    }

    public function verifyCompany(Request $request, Company $company)
    {
        $this->guard($request);
        $company->update(['verification_status' => 'verified', 'verified_at' => now()]);
        $company->verification()?->update(['status' => 'approved', 'reviewed_at' => now(), 'reviewed_by' => $request->user()->id]);
        return $this->ok(['company' => $company->fresh()], 'Company verified.');
    }

    public function rejectCompanyVerification(Request $request, Company $company)
    {
        $this->guard($request);
        $data = $request->validate(['reason' => 'required|string|max:500']);
        $company->update(['verification_status' => 'rejected']);
        $company->verification()?->update([
            'status' => 'rejected',
            'rejection_reason' => $data['reason'],
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);
        return $this->ok(['company' => $company->fresh()], 'Verification rejected.');
    }

    public function users(Request $request)
    {
        $this->guard($request);
        $users = User::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qb) => $qb
                ->where('name', 'like', '%' . $request->q . '%')
                ->orWhere('email', 'like', '%' . $request->q . '%')))
            ->when($request->filled('user_type'), fn ($q) => $q->where('user_type', $request->user_type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(min((int) $request->query('per_page', 15), 50));

        return $this->paginated($users, fn ($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'user_type' => $u->user_type,
            'status' => $u->status,
            'email_verified' => $u->email_verified_at !== null,
            'created_at' => $u->created_at?->toDateString(),
        ]);
    }

    public function updateUserStatus(Request $request, User $user)
    {
        $this->guard($request);
        abort_if($user->id === $request->user()->id, 422, 'You cannot change your own status.');
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'pending', 'suspended', 'blocked'])]]);
        $user->update(['status' => $data['status']]);
        return $this->ok(['user' => ['id' => $user->id, 'status' => $user->status]], 'User status updated.');
    }

    public function supportTickets(Request $request)
    {
        $this->guard($request);
        $tickets = SupportTicket::with(['user:id,name,email', 'category:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(min((int) $request->query('per_page', 15), 50));

        return $this->paginated($tickets, fn ($t) => [
            'id' => $t->id,
            'ticket_number' => $t->ticket_number,
            'subject' => $t->subject,
            'status' => $t->status,
            'priority' => $t->priority,
            'user' => $t->user ? ['id' => $t->user->id, 'name' => $t->user->name, 'email' => $t->user->email] : null,
            'category' => $t->category?->name,
            'created_at' => $t->created_at?->toDateString(),
        ]);
    }

    private function guard(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }
}
