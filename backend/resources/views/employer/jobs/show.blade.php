@extends('layouts.dashboard')
@section('title', $job->title)
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Job Details')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.jobs.index') }}">My Jobs</a></li>
    <li class="breadcrumb-item active">{{ Str::limit($job->title, 30) }}</li>
@endsection

@php
    $appStatusCounts = $job->applications->countBy('status');
    $statusIcons = ['applied' => 'bi-inbox', 'in_review' => 'bi-search', 'shortlisted' => 'bi-star', 'interview_scheduled' => 'bi-calendar-event', 'assessment' => 'bi-clipboard-check', 'offered' => 'bi-send', 'hired' => 'bi-person-check', 'rejected' => 'bi-x-circle', 'withdrawn' => 'bi-box-arrow-left'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div class="min-w-0">
        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <span class="status-badge status-{{ $job->status }} fs-6"><i class="bi bi-tag"></i> {{ ucfirst($job->status) }}</span>
            @if($job->is_featured)<span class="badge badge-soft-warning"><i class="bi bi-star-fill me-1"></i>Featured</span>@endif
            @if($job->is_remote)<span class="badge badge-soft-info"><i class="bi bi-wifi me-1"></i>Remote</span>@endif
            @if($job->is_internship)<span class="badge badge-soft-secondary">Internship</span>@endif
            @if($job->is_fresher_friendly)<span class="badge badge-soft-success">Fresher-friendly</span>@endif
        </div>
        <h4 class="mb-1 fw-800">{{ $job->title }}</h4>
        <div class="text-muted small">
            {{ $job->category?->name }} · {{ $job->jobType?->name }} · {{ $job->location }}
            @if($job->published_at) · Posted {{ $job->published_at->format('d M Y') }}@endif
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('employer.jobs.edit', $job) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <form method="POST" action="{{ route('employer.jobs.duplicate', $job) }}" class="d-inline">
            @csrf
            <button class="btn btn-outline-info"><i class="bi bi-files me-1"></i>Duplicate</button>
        </form>
        @if($job->status !== 'pending')
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-arrow-repeat me-1"></i>Status</button>
            <ul class="dropdown-menu dropdown-menu-end">
                @foreach(['active' => ['bi-play-fill', 'Activate'], 'paused' => ['bi-pause-fill', 'Pause'], 'closed' => ['bi-x-circle', 'Close']] as $st => [$icon, $lbl])
                    @if($job->status !== $st)
                    <li>
                        <form method="POST" action="{{ route('employer.jobs.status', $job) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $st }}">
                            <button class="dropdown-item" onclick="return confirm('Set job status to {{ $lbl }}?')"><i class="bi {{ $icon }} me-2"></i>{{ $lbl }}</button>
                        </form>
                    </li>
                    @endif
                @endforeach
            </ul>
        </div>
        @endif
        <form method="POST" action="{{ route('employer.jobs.destroy', $job) }}" class="d-inline">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger" onclick="return confirm('Delete this job? This cannot be undone.')"><i class="bi bi-trash me-1"></i>Delete</button>
        </form>
    </div>
</div>

@if($job->status === 'pending')
<div class="alert alert-warning"><i class="bi bi-clock me-2"></i>This job is awaiting admin approval before it can go live.</div>
@endif
@if($job->status === 'rejected' && $job->rejection_reason)
<div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Rejected: {{ $job->rejection_reason }}</div>
@endif
@if($job->application_deadline && $job->application_deadline->isFuture())
<div class="alert alert-info py-2"><i class="bi bi-calendar-event me-2"></i>Applications close on <strong>{{ $job->application_deadline->format('d M Y') }}</strong>.</div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Stats --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="kpi-card h-100"><div class="kpi-icon kpi-blue"><i class="bi bi-eye-fill"></i></div><div><div class="kpi-value">{{ $job->views_count ?? 0 }}</div><div class="kpi-label">Views</div></div></div></div>
            <div class="col-6 col-md-3"><div class="kpi-card h-100"><div class="kpi-icon kpi-amber"><i class="bi bi-people-fill"></i></div><div><div class="kpi-value">{{ $job->applications->count() }}</div><div class="kpi-label">Applicants</div></div></div></div>
            <div class="col-6 col-md-3"><div class="kpi-card h-100"><div class="kpi-icon kpi-teal"><i class="bi bi-person-plus-fill"></i></div><div><div class="kpi-value">{{ $job->vacancies }}</div><div class="kpi-label">Vacancies</div></div></div></div>
            <div class="col-6 col-md-3"><div class="kpi-card h-100"><div class="kpi-icon kpi-green"><i class="bi bi-calendar-event-fill"></i></div><div><div class="kpi-value fs-6 pt-2">{{ optional($job->application_deadline)->format('d M Y') ?? 'Open' }}</div><div class="kpi-label">Deadline</div></div></div></div>
        </div>

        {{-- Pipeline snapshot --}}
        @if($appStatusCounts->isNotEmpty())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Pipeline Snapshot</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach($appStatusCounts->sortDesc() as $status => $cnt)
                <span class="badge badge-soft-{{ in_array($status, ['hired','accepted','approved','active','paid','completed','verified','published','resolved']) ? 'success' : (in_array($status, ['rejected','declined','failed','cancelled','expired','suspended','banned','revoked']) ? 'danger' : (in_array($status, ['withdrawn','closed','paused','refunded','draft','applied','pending','issued','new','open']) ? 'secondary' : 'info')) }}">
                    <i class="bi {{ $statusIcons[$status] ?? 'bi-tag' }} me-1"></i>{{ str_replace('_',' ',$status) }} · {{ $cnt }}
                </span>
                @endforeach
            </div>
        </div></div>
        @endif

        {{-- Description --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Description</h6>
            <p class="mb-0" style="white-space:pre-line">{{ $job->description }}</p>
        </div></div>

        @if($job->responsibilities)
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Responsibilities</h6>
            <p class="mb-0" style="white-space:pre-line">{{ $job->responsibilities }}</p>
        </div></div>
        @endif

        @if($job->eligibility_criteria)
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Eligibility Criteria</h6>
            <p class="mb-0" style="white-space:pre-line">{{ $job->eligibility_criteria }}</p>
        </div></div>
        @endif

        @if(!empty($job->benefits) && (is_array($job->benefits) ? count($job->benefits) : true))
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Benefits</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach((is_array($job->benefits) ? $job->benefits : (json_decode($job->benefits, true) ?: [])) as $benefit)
                <span class="badge badge-soft-accent"><i class="bi bi-check2 me-1"></i>{{ $benefit }}</span>
                @endforeach
            </div>
        </div></div>
        @endif

        {{-- Skills --}}
        @if($job->skills->isNotEmpty())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Skills</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach($job->skills as $skill)
                <span class="skill-chip">{{ $skill->name }}</span>
                @endforeach
            </div>
        </div></div>
        @endif

        {{-- Screening questions --}}
        @if($job->screeningQuestions->isNotEmpty())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Screening Questions</h6>
            <ul class="mb-0">
                @foreach($job->screeningQuestions as $q)
                <li class="mb-1">{{ $q->question }} @if($q->is_required)<span class="text-danger">*</span>@endif</li>
                @endforeach
            </ul>
        </div></div>
        @endif

        {{-- Recent applicants --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center"><h6 class="mb-0">Recent Applicants</h6><a href="{{ route('employer.jobs.applications', $job) }}" class="small fw-semibold">View all</a></div>
            <div class="list-group list-group-flush">
                @forelse($job->applications->sortByDesc('applied_at')->take(5) as $app)
                <a href="{{ route('employer.applicants.show', $app) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <div class="candidate-avatar sm">
                        @if($app->candidate?->avatar)<img src="{{ asset('storage/'.$app->candidate->avatar) }}" alt="">@else{{ strtoupper(substr($app->candidate?->name ?? 'C', 0, 1)) }}@endif
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate">{{ $app->candidate?->name ?? 'Candidate' }}</div>
                        <div class="text-muted small">Applied {{ optional($app->applied_at)->format('M d, Y') }}</div>
                    </div>
                    <span class="status-badge status-{{ $app->status }}">{{ str_replace('_', ' ', $app->status) }}</span>
                </a>
                @empty
                <div class="empty-state py-4"><i class="bi bi-inbox"></i><p class="small mb-2">No applicants yet for this job.</p><a href="{{ route('employer.jobs.edit', $job) }}" class="btn btn-outline-primary btn-sm">Share job link</a></div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Job details --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Job Details</h6>
            <div class="row g-2">
                <div class="col-6"><div class="info-label">Category</div><div class="info-value">{{ $job->category?->name ?? '-' }}</div></div>
                <div class="col-6"><div class="info-label">Subcategory</div><div class="info-value">{{ $job->subcategory?->name ?? '-' }}</div></div>
                <div class="col-6"><div class="info-label">Job Type</div><div class="info-value">{{ $job->jobType?->name ?? '-' }}</div></div>
                <div class="col-6"><div class="info-label">Work Mode</div><div class="info-value">{{ $job->workMode?->name ?? '-' }}</div></div>
                <div class="col-6"><div class="info-label">Experience</div><div class="info-value">{{ $job->experienceLevel?->name ?? '-' }}</div></div>
                <div class="col-6"><div class="info-label">Qualification</div><div class="info-value">{{ $job->qualification?->name ?? '-' }}</div></div>
                <div class="col-6"><div class="info-label">Industry</div><div class="info-value">{{ $job->industry?->name ?? '-' }}</div></div>
                <div class="col-6"><div class="info-label">Salary</div><div class="info-value">{{ $job->formatted_salary ?? 'Not disclosed' }}</div></div>
                <div class="col-6"><div class="info-label">Location</div><div class="info-value">{{ $job->location }}</div></div>
                <div class="col-6"><div class="info-label">Published</div><div class="info-value">{{ optional($job->published_at)->format('d M Y') ?? '-' }}</div></div>
            </div>
        </div></div>

        {{-- Actions --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">Actions</h6>
            <div class="d-grid gap-2">
                <a href="{{ route('employer.jobs.applications', $job) }}" class="btn btn-primary"><i class="bi bi-people me-1"></i>View Applications ({{ $job->applications->count() }})</a>
                <a href="{{ route('employer.applicants.board') }}" class="btn btn-outline-primary"><i class="bi bi-kanban me-1"></i>Open Pipeline Board</a>
                <a href="{{ route('employer.jobs.edit', $job) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit Job</a>
                <form method="POST" action="{{ route('employer.jobs.duplicate', $job) }}">
                    @csrf
                    <button class="btn btn-outline-info w-100"><i class="bi bi-files me-1"></i>Duplicate Job</button>
                </form>
                @if($job->status !== 'pending')
                <form method="POST" action="{{ route('employer.jobs.status', $job) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $job->status === 'active' ? 'paused' : 'active' }}">
                    <button class="btn btn-outline-{{ $job->status === 'active' ? 'warning' : 'success' }} w-100">
                        <i class="bi bi-{{ $job->status === 'active' ? 'pause' : 'play' }}-fill me-1"></i>
                        {{ $job->status === 'active' ? 'Pause Job' : ($job->status === 'paused' ? 'Activate Job' : 'Mark Active') }}
                    </button>
                </form>
                @endif
            </div>
        </div></div>
    </div>
</div>
@endsection
