@extends('layouts.dashboard')
@section('title', 'Dashboard')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
@php
    $firstName = Str::before(auth()->user()->name, ' ');
    $planStatus = $subscription?->status ?? null;
@endphp

{{-- Page head --}}
<div class="admin-page-head">
    <div>
        <h4>Welcome back, {{ $firstName }}</h4>
        <p class="page-desc">Here's what's happening across <strong>{{ $company->name }}</strong> today.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employer.candidates.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-search me-1"></i>Find Candidates</a>
        <a href="{{ route('employer.jobs.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Post a Job</a>
    </div>
</div>

{{-- KPI cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon kpi-blue"><i class="bi bi-briefcase-fill"></i></div></div>
        <div><div class="kpi-value">{{ $stats['active_jobs'] }}</div><div class="kpi-label">Active Jobs · {{ $stats['total_jobs'] }} total</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon kpi-amber"><i class="bi bi-people-fill"></i></div>
            @php
                $d = $appsDelta ?? 0;
                $dCls = $d > 0 ? 'up' : ($d < 0 ? 'down' : 'flat');
                $dIcon = $d > 0 ? 'bi-arrow-up-right' : ($d < 0 ? 'bi-arrow-down-right' : 'bi-dash');
            @endphp
            <span class="kpi-delta {{ $dCls }}" title="Last 30 days vs previous 30 days"><i class="bi {{ $dIcon }}"></i>{{ abs($d) }}%</span></div>
        <div><div class="kpi-value">{{ $stats['total_applicants'] }}</div><div class="kpi-label">Applicants · {{ $stats['new_applicants'] }} new</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon kpi-purple"><i class="bi bi-star-fill"></i></div></div>
        <div><div class="kpi-value">{{ $stats['shortlisted'] }}</div><div class="kpi-label">Shortlisted</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon kpi-teal"><i class="bi bi-calendar2-event-fill"></i></div></div>
        <div><div class="kpi-value">{{ $stats['interviews'] }}</div><div class="kpi-label">Upcoming Interviews</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon kpi-green"><i class="bi bi-person-check-fill"></i></div></div>
        <div><div class="kpi-value">{{ $stats['hired'] }}</div><div class="kpi-label">Hires</div></div>
    </div></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Recent applicants --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Recent Applicants</h6>
                <a href="{{ route('employer.applicants.index') }}" class="small fw-semibold">View all <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentApplications as $app)
                <a href="{{ route('employer.applicants.show', $app) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <div class="candidate-avatar sm">
                        @if($app->candidate?->avatar)
                            <img src="{{ asset('storage/'.$app->candidate->avatar) }}" alt="">
                        @else
                            {{ strtoupper(substr($app->candidate?->name ?? 'C', 0, 1)) }}
                        @endif
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate">{{ $app->candidate?->name ?? 'Candidate' }}</div>
                        <div class="text-muted small text-truncate">{{ $app->job?->title }} · Applied {{ $app->applied_at?->format('M d, Y') }}</div>
                    </div>
                    <span class="status-badge status-{{ $app->status }}">{{ str_replace('_',' ',$app->status) }}</span>
                </a>
                @empty
                <div class="empty-state py-4">
                    <i class="bi bi-inbox"></i>
                    <h6 class="fw-700">No applicants yet</h6>
                    <p class="small mb-3">Share your job listings to start receiving candidates.</p>
                    <a href="{{ route('employer.jobs.index') }}" class="btn btn-primary btn-sm">Manage Jobs</a>
                </div>
                @endforelse
            </div>
        </div>

        {{-- Job performance mini-table --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-bar-chart me-2 text-primary"></i>Top Performing Jobs</h6>
                <div class="d-flex gap-2 align-items-center">
                    <a href="{{ route('employer.analytics.index') }}" class="small fw-semibold">Analytics <i class="bi bi-arrow-right"></i></a>
                    <a href="{{ route('employer.jobs.index') }}" class="small text-muted">All jobs</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Job</th><th class="text-center">Views</th><th class="text-center">Applicants</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    @forelse($topJobs as $job)
                        <tr>
                            <td>
                                <a href="{{ route('employer.jobs.show', $job) }}" class="fw-semibold text-decoration-none">{{ $job->title }}</a>
                                <div class="text-muted xsmall">{{ $job->location }} · {{ $job->vacancies }} vacancy(ies)</div>
                            </td>
                            <td class="text-center">{{ $job->views_count ?? 0 }}</td>
                            <td class="text-center fw-semibold">
                                <a href="{{ route('employer.jobs.applications', $job) }}" class="text-decoration-none">{{ $job->applications_count }}</a>
                            </td>
                            <td><span class="status-badge status-{{ $job->status }}">{{ ucfirst($job->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">
                            <div class="empty-state py-4">
                                <i class="bi bi-briefcase"></i>
                                <p class="small mb-2">No jobs posted yet.</p>
                                <a href="{{ route('employer.jobs.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Post Your First Job</a>
                            </div>
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Subscription status widget --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-gem me-2 text-primary"></i>Your Plan</h6>
                @if($subscription)
                    <span class="status-badge status-{{ $subscription->status }}">{{ ucfirst(str_replace('_',' ',$subscription->status)) }}</span>
                @endif
            </div>
            <div class="card-body">
                @if($subscription)
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="fw-bold fs-5">{{ $subscription->plan->name ?? 'Plan' }}</div>
                            <div class="text-muted small">
                                {{ $subscription->trial_ends_at?->isFuture() ? 'Trial ends' : 'Renews' }}
                                {{ $subscription->trial_ends_at?->isFuture() ? $subscription->trial_ends_at->format('d M Y') : $subscription->ends_at?->format('d M Y') }}
                            </div>
                        </div>
                        <i class="bi bi-patch-check-fill text-success fs-3"></i>
                    </div>
                    @if($remaining !== null)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">Job posts remaining</span>
                            <span class="fw-semibold">{{ $remaining }}</span>
                        </div>
                        <div class="progress" style="height:7px">
                            <div class="progress-bar" style="width: {{ min(100, max(8, $remaining * 10)) }}%"></div>
                        </div>
                    </div>
                    @endif
                @else
                    <div class="text-center py-2">
                        <i class="bi bi-gem fs-1 text-muted d-block mb-2"></i>
                        <p class="text-muted small mb-3">You're on the free plan. Upgrade for more job posts, candidate searches and team seats.</p>
                    </div>
                @endif
                <a href="{{ route('employer.subscription.index') }}" class="btn btn-outline-primary btn-sm w-100">
                    <i class="bi bi-arrow-up-circle me-1"></i>{{ $subscription ? 'Manage Plan' : 'Upgrade Plan' }}
                </a>
            </div>
        </div>

        {{-- Quick actions --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-lightning-charge me-2 text-primary"></i>Quick Actions</h6></div>
            <div class="card-body">
                <div class="qa-grid">
                    <a href="{{ route('employer.jobs.create') }}" class="qa-tile"><i class="bi bi-plus-lg"></i>Post a Job</a>
                    <a href="{{ route('employer.candidates.index') }}" class="qa-tile"><i class="bi bi-search"></i>Find Candidates</a>
                    <a href="{{ route('employer.applicants.board') }}" class="qa-tile"><i class="bi bi-kanban"></i>Pipeline</a>
                    <a href="{{ route('employer.interviews.index') }}" class="qa-tile"><i class="bi bi-calendar-event"></i>Interviews</a>
                    <a href="{{ route('employer.analytics.index') }}" class="qa-tile"><i class="bi bi-bar-chart"></i>Analytics</a>
                    <a href="{{ route('employer.company.edit') }}" class="qa-tile"><i class="bi bi-building"></i>Company</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
