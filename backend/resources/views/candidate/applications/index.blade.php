@extends('layouts.dashboard')
@section('title', 'My Applications')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'My Applications')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Applications</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@php
    // Real status enum from job_applications table
    $statusTabs = [
        'applied' => ['Applied', 'bi-send'],
        'in_review' => ['In Review', 'bi-hourglass-split'],
        'shortlisted' => ['Shortlisted', 'bi-star'],
        'interview_scheduled' => ['Interview', 'bi-camera-video'],
        'interview_completed' => ['Interview Done', 'bi-check2-circle'],
        'assessment' => ['Assessment', 'bi-pencil-square'],
        'offered' => ['Offered', 'bi-envelope-check'],
        'offer_accepted' => ['Offer Accepted', 'bi-hand-thumbs-up'],
        'offer_declined' => ['Offer Declined', 'bi-hand-thumbs-down'],
        'hired' => ['Hired', 'bi-trophy'],
        'rejected' => ['Rejected', 'bi-x-circle'],
        'withdrawn' => ['Withdrawn', 'bi-slash-circle'],
    ];
    $statusMeta = [
        'applied' => 'bi-send', 'in_review' => 'bi-hourglass-split', 'shortlisted' => 'bi-star',
        'interview_scheduled' => 'bi-camera-video', 'interview_completed' => 'bi-check2-circle',
        'assessment' => 'bi-pencil-square', 'offered' => 'bi-envelope-check',
        'offer_accepted' => 'bi-hand-thumbs-up', 'offer_declined' => 'bi-hand-thumbs-down',
        'hired' => 'bi-trophy', 'rejected' => 'bi-x-circle', 'withdrawn' => 'bi-slash-circle',
    ];
    $statusLabel = fn($s) => $statusTabs[$s][0] ?? Str::headline(str_replace('_', ' ', $s));
    $current = request('status');
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">My Applications</h4>
        <p class="text-muted mb-0">Track every application and its current status.</p>
    </div>
    <a href="{{ route('jobs.index') }}" class="btn btn-primary"><i class="bi bi-search me-1"></i>Find More Jobs</a>
</div>

{{-- Status filter tabs --}}
<div class="mb-4" style="overflow-x:auto">
    <ul class="nav nav-pills gap-1 flex-nowrap">
        <li class="nav-item flex-shrink-0">
            <a class="nav-link {{ !$current ? 'active' : '' }}" href="{{ route('candidate.applications.index') }}">
                All <span class="badge rounded-pill {{ !$current ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' }} ms-1">{{ $counts->sum() }}</span>
            </a>
        </li>
        @foreach($statusTabs as $s => [$label, $icon])
        <li class="nav-item flex-shrink-0">
            <a class="nav-link {{ $current === $s ? 'active' : '' }}" href="{{ route('candidate.applications.index', ['status' => $s]) }}">
                <i class="bi {{ $icon }} me-1"></i>{{ $label }} <span class="badge rounded-pill {{ $current === $s ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' }} ms-1">{{ $counts[$s] ?? 0 }}</span>
            </a>
        </li>
        @endforeach
    </ul>
</div>

<div class="job-list-v2">
    @forelse($applications as $app)
    <div class="job-card-v2">
        <div class="job-card-v2-body">
            <div class="job-card-v2-logo">
                @if($app->job->company?->logo)
                    <img src="{{ asset('storage/'.$app->job->company->logo) }}" alt="{{ $app->job->company->name }}">
                @else
                    <div class="logo-fallback">{{ strtoupper(substr($app->job->company?->name ?? 'C', 0, 1)) }}</div>
                @endif
            </div>
            <div class="job-card-v2-main">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="min-w-0">
                        <a href="{{ route('candidate.applications.show', $app) }}" class="job-card-v2-title">{{ $app->job->title }}</a>
                        <div class="job-card-v2-company">
                            <a href="{{ route('companies.show', $app->job->company) }}">{{ $app->job->company?->name }}</a>
                            @if($app->job->company?->verification_status === 'verified')<i class="bi bi-patch-check-fill text-primary"></i>@endif
                        </div>
                    </div>
                    <span class="status-badge status-{{ $app->status }} flex-shrink-0">
                        <i class="bi {{ $statusMeta[$app->status] ?? 'bi-circle' }}"></i>{{ $statusLabel($app->status) }}
                    </span>
                </div>
                <div class="job-card-v2-meta">
                    <span><i class="bi bi-geo-alt"></i>{{ $app->job->location }}</span>
                    @if($app->job->jobType?->name)<span><i class="bi bi-clock"></i>{{ $app->job->jobType->name }}</span>@endif
                    @if($app->job->workMode?->name)<span><i class="bi bi-laptop"></i>{{ $app->job->workMode->name }}</span>@endif
                </div>
                <div class="job-card-v2-footer">
                    <span class="job-posted"><i class="bi bi-calendar-event me-1"></i>Applied {{ $app->applied_at?->format('M d, Y') }}</span>
                    <span class="d-flex gap-2 align-items-center">
                        @if($app->resume)<span class="text-muted xsmall"><i class="bi bi-file-earmark-person me-1"></i>{{ $app->resume->title }}</span>@endif
                        <a href="{{ route('candidate.applications.show', $app) }}" class="btn btn-sm btn-outline-primary">View <i class="bi bi-arrow-right ms-1"></i></a>
                    </span>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="card"><div class="card-body">
        <div class="empty-state">
            <i class="bi bi-briefcase"></i>
            <h5>{{ $current ? 'No ' . strtolower($statusLabel($current)) . ' applications' : 'No applications yet' }}</h5>
            <p>{{ $current ? 'Try a different status filter or keep browsing.' : 'Start applying to jobs that match your skills.' }}</p>
            <a href="{{ route('jobs.index') }}" class="btn btn-primary">Browse Jobs</a>
        </div>
    </div></div>
    @endforelse
</div>

<div class="mt-3 d-flex justify-content-center">{{ $applications->links() }}</div>
@endsection
