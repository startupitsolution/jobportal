@extends('layouts.dashboard')
@section('title', $job->title)
@section('page_title', 'Job Details')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.jobs.index') }}">Jobs</a></li>
    <li class="breadcrumb-item active">{{ Str::limit($job->title, 30) }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">{{ $job->title }}</h4>
        <p class="text-muted mb-0">
            {{ $job->company?->name ?? 'No company' }} ·
            {{ $job->location }} ·
            Posted {{ $job->created_at->format('M d, Y') }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.jobs.edit', $job) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('admin.jobs.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Overview --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="status-badge status-{{ $job->status }}">{{ ucfirst($job->status) }}</span>
                @if($job->is_featured)<span class="badge badge-soft-accent"><i class="bi bi-star-fill me-1"></i>Featured</span>@endif
                @if($job->is_remote)<span class="badge badge-soft-info"><i class="bi bi-geo-alt me-1"></i>Remote</span>@endif
                @if($job->is_fresher_friendly)<span class="badge badge-soft-success">Fresher friendly</span>@endif
                @if($job->is_internship)<span class="badge badge-soft-warning">Internship</span>@endif
            </div>
            <div class="row g-3">
                <div class="col-md-4"><div class="text-muted small text-uppercase">Category</div><div class="fw-semibold">{{ $job->category?->name ?? '-' }}</div></div>
                <div class="col-md-4"><div class="text-muted small text-uppercase">Subcategory</div><div class="fw-semibold">{{ $job->subcategory?->name ?? '-' }}</div></div>
                <div class="col-md-4"><div class="text-muted small text-uppercase">Job Type</div><div class="fw-semibold">{{ $job->jobType?->name ?? '-' }}</div></div>
                <div class="col-md-4"><div class="text-muted small text-uppercase">Work Mode</div><div class="fw-semibold">{{ $job->workMode?->name ?? '-' }}</div></div>
                <div class="col-md-4"><div class="text-muted small text-uppercase">Experience</div><div class="fw-semibold">{{ $job->experienceLevel?->name ?? '-' }}</div></div>
                <div class="col-md-4"><div class="text-muted small text-uppercase">Vacancies</div><div class="fw-semibold">{{ $job->vacancies }}</div></div>
                <div class="col-md-4"><div class="text-muted small text-uppercase">Location</div><div class="fw-semibold">{{ $job->location }}</div></div>
                <div class="col-md-4"><div class="text-muted small text-uppercase">Salary</div><div class="fw-semibold">{{ $job->formatted_salary ?? 'Not disclosed' }}</div></div>
                <div class="col-md-4"><div class="text-muted small text-uppercase">Deadline</div><div class="fw-semibold">{{ $job->application_deadline?->format('M d, Y') ?? 'No deadline' }}</div></div>
            </div>
        </div></div>

        {{-- Description --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Description</h6>
            <div style="white-space:pre-line">{{ $job->description }}</div>
            @if($job->responsibilities)
            <h6 class="card-title mt-4">Responsibilities</h6>
            <div style="white-space:pre-line">{{ $job->responsibilities }}</div>
            @endif
            @if($job->eligibility_criteria)
            <h6 class="card-title mt-4">Eligibility Criteria</h6>
            <div style="white-space:pre-line">{{ $job->eligibility_criteria }}</div>
            @endif
            @if($job->benefits)
            <h6 class="card-title mt-4">Benefits</h6>
            <div style="white-space:pre-line">{{ $job->benefits }}</div>
            @endif
        </div></div>

        {{-- Skills --}}
        @if($job->skills->isNotEmpty())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Skills</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach($job->skills as $skill)
                <span class="badge badge-soft-primary">{{ $skill->name }}@if($skill->pivot?->is_required) <i class="bi bi-star-fill" title="Required"></i>@endif</span>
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
                <li>{{ $q->question }} @if($q->is_required)<span class="text-danger">*</span>@endif <span class="text-muted small">({{ $q->type }})</span></li>
                @endforeach
            </ul>
        </div></div>
        @endif

        {{-- Applications --}}
        <div class="card"><div class="card-body p-0">
            <div class="card-body pb-0 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0">Applications</h6>
                <span class="badge badge-soft-primary">{{ $job->applications->count() }} total</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Candidate</th><th>Status</th><th>Applied</th><th>Expected Salary</th></tr></thead>
                    <tbody>
                        @forelse($job->applications->take(10) as $app)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-initials" style="width:32px;height:32px;font-size:.75rem">{{ strtoupper(substr($app->candidate?->name ?? 'C',0,1)) }}</span>
                                    <span class="fw-semibold small">{{ $app->candidate?->name ?? 'Unknown' }}</span>
                                </div>
                            </td>
                            <td><span class="badge bg-secondary">{{ ucfirst($app->status) }}</span></td>
                            <td class="text-muted small">{{ $app->applied_at?->format('M d, Y') ?? $app->created_at->format('M d, Y') }}</td>
                            <td class="small">{{ $app->expected_salary ? $app->expected_salary : '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No applications yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>

    <div class="col-lg-4">
        {{-- Company --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Company</h6>
            @if($job->company)
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="avatar-initials" style="width:44px;height:44px">{{ strtoupper(substr($job->company->name,0,1)) }}</div>
                <div>
                    <a href="{{ route('admin.companies.show', $job->company) }}" class="fw-semibold text-decoration-none">{{ $job->company->name }}</a>
                    <div class="text-muted small">{{ $job->company->industry?->name ?? '' }}</div>
                </div>
            </div>
            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Verification</span><span class="status-badge status-{{ $job->company->verification_status }}">{{ ucfirst($job->company->verification_status ?? 'none') }}</span></div>
            @else
            <p class="text-muted mb-0">No company linked.</p>
            @endif
        </div></div>

        {{-- Stats --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Stats</h6>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Views</span><strong>{{ $job->views_count ?? 0 }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Applications</span><strong>{{ $job->applications_count ?? $job->applications->count() }}</strong></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Saves</span><strong>{{ $job->savedByUsers()->count() }}</strong></div>
        </div></div>

        {{-- Timeline / moderation info --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Moderation Info</h6>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Posted by</span><strong>{{ $job->postedBy?->name ?? '-' }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Posted at</span><strong>{{ $job->created_at->format('M d, Y H:i') }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Published at</span><strong>{{ $job->published_at?->format('M d, Y H:i') ?? '-' }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Approved at</span><strong>{{ $job->approved_at?->format('M d, Y H:i') ?? '-' }}</strong></div>
            @if($job->featured_until)<div class="d-flex justify-content-between"><span class="text-muted">Featured until</span><strong>{{ $job->featured_until->format('M d, Y') }}</strong></div>@endif
            @if($job->rejection_reason)
            <div class="alert alert-danger small mt-3 mb-0"><strong>Rejection reason:</strong> {{ $job->rejection_reason }}</div>
            @endif
        </div></div>

        {{-- Actions --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">Actions</h6>
            <div class="d-grid gap-2">
                @if(in_array($job->status, ['pending','draft']))
                <form method="POST" action="{{ route('admin.jobs.approve', $job) }}">
                    @csrf
                    <button class="btn btn-success w-100" onclick="return confirm('Approve and publish this job?')"><i class="bi bi-check-circle me-1"></i>Approve & Publish</button>
                </form>
                <button class="btn btn-outline-danger w-100" data-bs-toggle="collapse" data-bs-target="#rejectBox"><i class="bi bi-x-circle me-1"></i>Reject</button>
                <div class="collapse" id="rejectBox">
                    <form method="POST" action="{{ route('admin.jobs.reject', $job) }}" class="d-flex gap-2 mt-2">
                        @csrf
                        <input name="reason" class="form-control form-control-sm" placeholder="Rejection reason" required maxlength="500">
                        <button class="btn btn-sm btn-danger">Reject</button>
                    </form>
                </div>
                @endif

                <form method="POST" action="{{ route('admin.jobs.feature', $job) }}">
                    @csrf
                    <button class="btn {{ $job->is_featured ? 'btn-outline-warning' : 'btn-outline-primary' }} w-100">
                        <i class="bi bi-star me-1"></i>{{ $job->is_featured ? 'Remove Featured' : 'Mark Featured' }}
                    </button>
                </form>

                @if($job->status === 'active')
                <form method="POST" action="{{ route('admin.jobs.close', $job) }}">
                    @csrf
                    <button class="btn btn-outline-danger w-100" onclick="return confirm('Close this job?')"><i class="bi bi-lock me-1"></i>Close Job</button>
                </form>
                @endif

                <hr>
                <form method="POST" action="{{ route('admin.jobs.destroy', $job) }}" onsubmit="return confirm('Delete this job? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger w-100"><i class="bi bi-trash me-1"></i>Delete Job</button>
                </form>
            </div>
        </div></div>
    </div>
</div>
@endsection
