@extends('layouts.dashboard')
@section('title', 'Dashboard')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@php
    $completion = (int) ($stats['profile_completion'] ?? 0);
    $firstName = Str::before($user->name, ' ');

    // Real-data completeness prompts (mirrors CandidateProfile::recalculateCompletion weights)
    $missing = [];
    if (!$profile?->headline) $missing[] = ['label' => 'Add a professional headline', 'route' => 'candidate.profile.edit', 'icon' => 'bi-person-badge'];
    if (!$profile?->about) $missing[] = ['label' => 'Write an "About" summary', 'route' => 'candidate.profile.edit', 'icon' => 'bi-card-text'];
    if (!$profile?->experiences()->exists()) $missing[] = ['label' => 'Add work experience', 'route' => 'candidate.profile.edit', 'icon' => 'bi-briefcase'];
    if (!$profile?->educations()->exists()) $missing[] = ['label' => 'Add education', 'route' => 'candidate.profile.edit', 'icon' => 'bi-mortarboard'];
    if (!$profile?->skills()->exists()) $missing[] = ['label' => 'Add your skills', 'route' => 'candidate.profile.edit', 'icon' => 'bi-lightning-charge'];
    if (!$user->avatar) $missing[] = ['label' => 'Upload a profile photo', 'route' => 'candidate.profile.edit', 'icon' => 'bi-camera'];
    if (!$profile?->current_location) $missing[] = ['label' => 'Set your location', 'route' => 'candidate.profile.edit', 'icon' => 'bi-geo-alt'];
    if (!$profile?->documents()->where('type', 'resume')->exists() && $user->resumes()->count() === 0) $missing[] = ['label' => 'Upload or build a resume', 'route' => 'candidate.resumes.index', 'icon' => 'bi-journal-text'];

    $hasResume = $user->resumes()->exists() || ($profile?->documents()->where('type', 'resume')->exists() ?? false);
    $statusMeta = [
        'applied' => ['bi-send', 'Applied'], 'in_review' => ['bi-hourglass-split', 'In Review'],
        'shortlisted' => ['bi-star', 'Shortlisted'], 'interview_scheduled' => ['bi-camera-video', 'Interview'],
        'interview_completed' => ['bi-check2-circle', 'Interview Done'], 'assessment' => ['bi-pencil-square', 'Assessment'],
        'offered' => ['bi-envelope-check', 'Offered'], 'offer_accepted' => ['bi-hand-thumbs-up', 'Offer Accepted'],
        'offer_declined' => ['bi-hand-thumbs-down', 'Offer Declined'], 'hired' => ['bi-trophy', 'Hired'],
        'rejected' => ['bi-x-circle', 'Rejected'], 'withdrawn' => ['bi-slash-circle', 'Withdrawn'],
    ];
    $savedPreview = $user->savedJobs()->with(['company', 'city', 'jobType'])->latest('saved_jobs.created_at')->take(4)->get();
@endphp

@section('content')
{{-- Welcome header --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="mb-1">Welcome back, {{ $firstName }}</h4>
        <p class="text-muted mb-0">Here's what's happening with your job search.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('jobs.index') }}" class="btn btn-primary"><i class="bi bi-search me-1"></i>Find Jobs</a>
        <a href="{{ route('candidate.resume-builder.templates') }}" class="btn btn-outline-primary"><i class="bi bi-pencil-square me-1"></i>New Resume</a>
    </div>
</div>

{{-- Profile completion --}}
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center g-3">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-3">
                    <div class="position-relative flex-shrink-0" style="width:64px;height:64px">
                        <svg viewBox="0 0 36 36" style="width:64px;height:64px;transform:rotate(-90deg)">
                            <circle cx="18" cy="18" r="15.915" fill="none" stroke="#EEEAFE" stroke-width="3.2"/>
                            <circle cx="18" cy="18" r="15.915" fill="none" stroke="url(#dashGrad)" stroke-width="3.2"
                                    stroke-linecap="round" stroke-dasharray="{{ $completion }} 100"/>
                            <defs><linearGradient id="dashGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#7138ED"/><stop offset="100%" stop-color="#2447F5"/>
                            </linearGradient></defs>
                        </svg>
                        <span class="position-absolute top-50 start-50 translate-middle fw-800 fs-6" style="color:#10113D">{{ $completion }}%</span>
                    </div>
                    <div>
                        <div class="fw-bold">Profile strength</div>
                        <div class="text-muted small">{{ $completion >= 100 ? 'Your profile is complete â€” nice work!' : 'Complete your profile to get noticed by employers' }}</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                @if(count($missing))
                    <div class="d-flex flex-wrap gap-2">
                        @foreach(array_slice($missing, 0, 4) as $m)
                            <a href="{{ route($m['route']) }}" class="badge rounded-pill text-decoration-none badge-soft-primary border border-primary-subtle">
                                <i class="bi {{ $m['icon'] }} me-1"></i>{{ $m['label'] }}
                            </a>
                        @endforeach
                        @if(count($missing) > 4)<span class="badge rounded-pill badge-soft-secondary">+{{ count($missing) - 4 }} more</span>@endif
                    </div>
                    <div class="mt-2"><a href="{{ route('candidate.profile.edit') }}" class="small fw-semibold">Complete profile <i class="bi bi-arrow-right"></i></a></div>
                @else
                    <div class="text-success small"><i class="bi bi-check-circle-fill me-1"></i>All profile sections look great.</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Resume status strip --}}
<div class="card mb-4 border-0" style="background:linear-gradient(135deg,#EEEAFE,#F5F6FC)">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="gradient-icon"><i class="bi bi-journal-text"></i></div>
            <div>
                <div class="fw-bold">{{ $hasResume ? 'Your resume is ready' : 'You don\'t have a resume yet' }}</div>
                <div class="text-muted small">{{ $hasResume ? 'Keep it updated so employers see your best work.' : 'Upload an existing file or build one with our templates.' }}</div>
            </div>
        </div>
        <div class="d-flex gap-2">
            @if($hasResume)
                <a href="{{ route('candidate.resumes.index') }}" class="btn btn-outline-primary btn-sm">Manage Resumes</a>
            @else
                <a href="{{ route('candidate.resumes.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-upload me-1"></i>Upload Resume</a>
                <a href="{{ route('candidate.resume-builder.templates') }}" class="btn btn-outline-primary btn-sm">Build One</a>
            @endif
        </div>
    </div>
</div>

{{-- KPI cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="{{ route('candidate.applications.index') }}" class="text-decoration-none">
            <div class="kpi-card h-100"><div class="kpi-icon kpi-blue"><i class="bi bi-briefcase"></i></div>
                <div><div class="kpi-value">{{ $stats['applications'] }}</div><div class="kpi-label">Applications</div></div></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('candidate.applications.index', ['status' => 'in_review']) }}" class="text-decoration-none">
            <div class="kpi-card h-100"><div class="kpi-icon kpi-amber"><i class="bi bi-hourglass-split"></i></div>
                <div><div class="kpi-value">{{ $stats['in_review'] }}</div><div class="kpi-label">In Progress</div></div></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('candidate.interviews.index') }}" class="text-decoration-none">
            <div class="kpi-card h-100"><div class="kpi-icon kpi-purple"><i class="bi bi-camera-video"></i></div>
                <div><div class="kpi-value">{{ $stats['interviews'] }}</div><div class="kpi-label">Upcoming Interviews</div></div></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('candidate.offers.index') }}" class="text-decoration-none">
            <div class="kpi-card h-100"><div class="kpi-icon kpi-green"><i class="bi bi-envelope-check"></i></div>
                <div><div class="kpi-value">{{ $stats['offers'] }}</div><div class="kpi-label">Offers</div></div></div>
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Recent applications --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Applications</h6>
                <a href="{{ route('candidate.applications.index') }}" class="small fw-semibold">View all</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentApplications as $app)
                    @php $meta = $statusMeta[$app->status] ?? ['bi-circle', ucfirst(str_replace('_', ' ', $app->status))]; @endphp
                    <a href="{{ route('candidate.applications.show', $app) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        <div class="job-company-logo">
                            @if($app->job->company?->logo)<img src="{{ asset('storage/'.$app->job->company->logo) }}" alt="{{ $app->job->company->name }}">
                            @else<span class="logo-fallback">{{ strtoupper(substr($app->job->company?->name ?? 'C', 0, 1)) }}</span>@endif
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $app->job->title }}</div>
                            <div class="text-muted small text-truncate">{{ $app->job->company?->name }} Â· {{ $app->job->location }}</div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <span class="status-badge status-{{ $app->status }}"><i class="bi {{ $meta[0] }}"></i>{{ $meta[1] }}</span>
                            <div class="text-muted xsmall mt-1">{{ $app->applied_at?->format('M d, Y') }}</div>
                        </div>
                    </a>
                @empty
                    <div class="empty-state">
                        <i class="bi bi-briefcase"></i>
                        <h5>No applications yet</h5>
                        <p>Start applying to jobs that match your skills.</p>
                        <a href="{{ route('jobs.index') }}" class="btn btn-primary">Browse Jobs</a>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Recommended jobs rail --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-stars me-2 text-primary"></i>Recommended For You</h6>
                <a href="{{ route('candidate.recommended-jobs.index') }}" class="small fw-semibold">See all</a>
            </div>
            <div class="card-body">
                @if($recommendedJobs->isNotEmpty())
                    <div class="job-list-mini">
                        @foreach($recommendedJobs->take(4) as $job)
                            <a href="{{ route('jobs.show', $job) }}" class="job-mini-card">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="job-company-logo">
                                        @if($job->company?->logo)<img src="{{ asset('storage/'.$job->company->logo) }}" alt="{{ $job->company->name }}">
                                        @else<span class="logo-fallback">{{ strtoupper(substr($job->company?->name ?? 'C', 0, 1)) }}</span>@endif
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="t text-truncate">{{ $job->title }}</div>
                                        <div class="c">{{ $job->company?->name }} Â· {{ $job->location }}</div>
                                        <div class="c">{{ $job->jobType?->name ?? '' }}{{ $job->formatted_salary ? ' Â· ' . $job->formatted_salary : '' }}</div>
                                    </div>
                                    <i class="bi bi-chevron-right text-muted"></i>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state py-4">
                        <i class="bi bi-stars"></i>
                        <p class="mb-2">No recommendations yet â€” add skills to your profile for better matches.</p>
                        <a href="{{ route('candidate.profile.edit') }}" class="btn btn-outline-primary btn-sm">Update Skills</a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Upcoming interviews --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-camera-video me-2 text-primary"></i>Upcoming Interviews</h6>
                <a href="{{ route('candidate.interviews.index') }}" class="small fw-semibold">All</a>
            </div>
            <div class="card-body">
                @forelse($upcomingInterviews as $iv)
                    <div class="interview-item">
                        <div class="interview-date">
                            <div class="d">{{ $iv->scheduled_at->format('d') }}</div>
                            <div class="m">{{ $iv->scheduled_at->format('M') }}</div>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $iv->title ?: ($iv->application->job->title . ' Interview') }}</div>
                            <div class="text-muted small text-truncate">{{ $iv->application->job->company?->name }}</div>
                            <div class="text-muted xsmall">{{ $iv->scheduled_at->format('h:i A') }} Â· {{ ucfirst(str_replace('_', ' ', $iv->type)) }}</div>
                            @if($iv->meeting_link)
                                <a href="{{ $iv->meeting_link }}" target="_blank" rel="noopener" class="small fw-semibold"><i class="bi bi-box-arrow-up-right me-1"></i>Join meeting</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="empty-state py-4">
                        <i class="bi bi-camera-video"></i>
                        <p class="mb-0 small">No interviews scheduled right now.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Saved jobs preview --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-heart me-2 text-primary"></i>Saved Jobs</h6>
                <a href="{{ route('candidate.saved-jobs.index') }}" class="small fw-semibold">View all ({{ $stats['saved_jobs'] }})</a>
            </div>
            <div class="card-body">
                @forelse($savedPreview as $job)
                    <a href="{{ route('jobs.show', $job) }}" class="job-mini-card mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="flex-grow-1 min-w-0">
                                <div class="t text-truncate">{{ $job->title }}</div>
                                <div class="c text-truncate">{{ $job->company?->name }} Â· {{ $job->location }}</div>
                            </div>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </div>
                    </a>
                @empty
                    <div class="empty-state py-4">
                        <i class="bi bi-heart"></i>
                        <p class="mb-2 small">Jobs you save will show up here.</p>
                        <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary btn-sm">Find Jobs</a>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Quick stats --}}
        <div class="card">
            <div class="card-body">
                <h6 class="mb-3">Quick Stats</h6>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted d-flex align-items-center gap-2"><i class="bi bi-eye"></i>Profile views</span>
                    <strong>{{ $stats['profile_views'] }}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted d-flex align-items-center gap-2"><i class="bi bi-bookmark"></i>Saved jobs</span>
                    <strong>{{ $stats['saved_jobs'] }}</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted d-flex align-items-center gap-2"><i class="bi bi-journal-text"></i>Resumes</span>
                    <strong>{{ $user->resumes()->count() }}</strong>
                </div>
                <hr class="my-3">
                <a href="{{ route('candidate.profile') }}" class="small fw-semibold d-block text-center">View public profile <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
</div>
@endsection
