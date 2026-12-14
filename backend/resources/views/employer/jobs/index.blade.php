@extends('layouts.dashboard')
@section('title', 'My Jobs')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'My Jobs')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item active">My Jobs</li>
@endsection

@php
    $jobStatuses = ['draft', 'pending', 'active', 'paused', 'closed', 'expired', 'rejected'];
    $statusMeta = [
        'draft' => ['icon' => 'bi-pencil-square', 'label' => 'Draft'],
        'pending' => ['icon' => 'bi-clock', 'label' => 'Pending Approval'],
        'active' => ['icon' => 'bi-play-circle', 'label' => 'Active'],
        'paused' => ['icon' => 'bi-pause-circle', 'label' => 'Paused'],
        'closed' => ['icon' => 'bi-x-circle', 'label' => 'Closed'],
        'expired' => ['icon' => 'bi-hourglass-bottom', 'label' => 'Expired'],
        'rejected' => ['icon' => 'bi-slash-circle', 'label' => 'Rejected'],
    ];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">My Jobs</h4>
        <p class="text-muted mb-0">Manage your job postings and track applicants.</p>
    </div>
    <a href="{{ route('employer.jobs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Post a Job</a>
</div>

{{-- Status tabs --}}
<ul class="nav nav-pills flex-nowrap gap-2 mb-3 overflow-auto pb-1" style="scrollbar-width:thin">
    <li class="nav-item">
        <a class="nav-link {{ !request('status') ? 'active' : '' }}" href="{{ route('employer.jobs.index', request()->except('status')) }}">
            All <span class="badge bg-light text-dark ms-1">{{ $counts->sum() }}</span>
        </a>
    </li>
    @foreach($jobStatuses as $s)
    <li class="nav-item">
        <a class="nav-link {{ request('status') === $s ? 'active' : '' }}" href="{{ route('employer.jobs.index', array_merge(request()->except('status'), ['status' => $s])) }}">
            <i class="bi {{ $statusMeta[$s]['icon'] }} me-1"></i>{{ $statusMeta[$s]['label'] }}
            <span class="badge bg-light text-dark ms-1">{{ $counts[$s] ?? 0 }}</span>
        </a>
    </li>
    @endforeach
</ul>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body py-3">
    <form method="GET" action="{{ route('employer.jobs.index') }}" class="row g-2 align-items-end">
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <div class="col-md-7">
            <label class="form-label small mb-1">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Search job title..." value="{{ request('q') }}">
            </div>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('employer.jobs.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div></div>

{{-- Jobs table --}}
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th class="text-center">Views</th>
                        <th class="text-center">Applicants</th>
                        <th>Posted</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobs as $job)
                    <tr>
                        <td>
                            <a href="{{ route('employer.jobs.show', $job) }}" class="fw-semibold text-decoration-none">{{ $job->title }}</a>
                            <div class="text-muted xsmall">{{ $job->jobType?->name }} · {{ $job->vacancies }} vacancy(ies)</div>
                        </td>
                        <td>{{ $job->category?->name ?? '-' }}</td>
                        <td class="text-muted small">{{ $job->location }}</td>
                        <td class="text-center">{{ $job->views_count ?? 0 }}</td>
                        <td class="text-center">
                            <a href="{{ route('employer.jobs.applications', $job) }}" class="fw-semibold text-decoration-none">{{ $job->applications_count }}</a>
                        </td>
                        <td class="text-muted small">{{ $job->published_at?->format('d M Y') ?? $job->created_at->format('d M Y') }}</td>
                        <td><span class="status-badge status-{{ $job->status }}"><i class="bi {{ $statusMeta[$job->status]['icon'] ?? 'bi-tag' }}"></i> {{ $statusMeta[$job->status]['label'] ?? ucfirst($job->status) }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('employer.jobs.show', $job) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('employer.jobs.edit', $job) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" title="More"><i class="bi bi-three-dots"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <form method="POST" action="{{ route('employer.jobs.duplicate', $job) }}">
                                                @csrf
                                                <button class="dropdown-item"><i class="bi bi-files me-2"></i>Duplicate</button>
                                            </form>
                                        </li>
                                        @if($job->status !== 'pending')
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
                                        @endif
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" action="{{ route('employer.jobs.destroy', $job) }}">
                                                @csrf @method('DELETE')
                                                <button class="dropdown-item text-danger" onclick="return confirm('Delete this job? This cannot be undone.')"><i class="bi bi-trash me-2"></i>Delete</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8">
                        <div class="empty-state py-5">
                            <i class="bi bi-briefcase"></i>
                            <h6 class="fw-700">No jobs found</h6>
                            <p class="small mb-3">{{ request('q') || request('status') ? 'Try adjusting your filters.' : 'Post your first job to start receiving applicants.' }}</p>
                            @if(!(request('q') || request('status')))
                            <a href="{{ route('employer.jobs.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Post a Job</a>
                            @else
                            <a href="{{ route('employer.jobs.index') }}" class="btn btn-outline-primary btn-sm">Clear filters</a>
                            @endif
                        </div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($jobs->hasPages())
    <div class="card-footer">{{ $jobs->links() }}</div>
    @endif
</div>
@endsection
