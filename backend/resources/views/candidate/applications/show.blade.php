@extends('layouts.dashboard')
@section('title', 'Application Details')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Application Details')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('candidate.applications.index') }}">Applications</a></li>
    <li class="breadcrumb-item active">{{ $application->job->title }}</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@php
    $statusMeta = [
        'applied' => ['bi-send', 'Applied'], 'in_review' => ['bi-hourglass-split', 'In Review'],
        'shortlisted' => ['bi-star', 'Shortlisted'], 'interview_scheduled' => ['bi-camera-video', 'Interview Scheduled'],
        'interview_completed' => ['bi-check2-circle', 'Interview Completed'], 'assessment' => ['bi-pencil-square', 'Assessment'],
        'offered' => ['bi-envelope-check', 'Offered'], 'offer_accepted' => ['bi-hand-thumbs-up', 'Offer Accepted'],
        'offer_declined' => ['bi-hand-thumbs-down', 'Offer Declined'], 'hired' => ['bi-trophy', 'Hired'],
        'rejected' => ['bi-x-circle', 'Rejected'], 'withdrawn' => ['bi-slash-circle', 'Withdrawn'],
    ];
    $meta = $statusMeta[$application->status] ?? ['bi-circle', Str::headline(str_replace('_', ' ', $application->status))];
    $histories = $application->statusHistories->sortBy(fn($h) => $h->changed_at ?? $h->created_at)->values();
    $lastStatus = $histories->last()?->to_status;
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h4 class="mb-0">Application Details</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('candidate.applications.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <a href="{{ route('jobs.show', $application->job) }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-up-right me-1"></i>View Job</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Job info --}}
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="job-company-logo lg">
                        @if($application->job->company?->logo)<img src="{{ asset('storage/'.$application->job->company->logo) }}" alt="{{ $application->job->company->name }}">
                        @else<span class="logo-fallback">{{ strtoupper(substr($application->job->company?->name ?? 'C', 0, 1)) }}</span>@endif
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <h5 class="mb-1">{{ $application->job->title }}</h5>
                        <div class="text-muted">{{ $application->job->company?->name }} · {{ $application->job->location }}</div>
                    </div>
                    <span class="status-badge status-{{ $application->status }} flex-shrink-0"><i class="bi {{ $meta[0] }}"></i>{{ $meta[1] }}</span>
                </div>
                <div class="row g-3">
                    <div class="col-6 col-md-3"><div class="info-label">Applied</div><div class="info-value">{{ $application->applied_at?->format('d M Y') }}</div></div>
                    <div class="col-6 col-md-3"><div class="info-label">Status</div><div class="info-value"><span class="status-badge status-{{ $application->status }}"><i class="bi {{ $meta[0] }}"></i>{{ $meta[1] }}</span></div></div>
                    <div class="col-6 col-md-3"><div class="info-label">Resume</div><div class="info-value text-truncate" title="{{ $application->resume?->title }}">{{ $application->resume?->title ?? 'Uploaded file' }}</div></div>
                    <div class="col-6 col-md-3"><div class="info-label">Expected Salary</div><div class="info-value">{{ $application->expected_salary ? 'Rs. ' . number_format($application->expected_salary) : '-' }}</div></div>
                </div>
                @if($application->job->jobType?->name || $application->job->workMode?->name)
                <div class="mt-3 d-flex flex-wrap gap-2">
                    @if($application->job->jobType?->name)<span class="badge badge-soft-secondary"><i class="bi bi-clock me-1"></i>{{ $application->job->jobType->name }}</span>@endif
                    @if($application->job->workMode?->name)<span class="badge badge-soft-secondary"><i class="bi bi-laptop me-1"></i>{{ $application->job->workMode->name }}</span>@endif
                    @if($application->job->is_remote)<span class="badge badge-soft-accent"><i class="bi bi-geo me-1"></i>Remote</span>@endif
                </div>
                @endif
            </div>
        </div>

        {{-- Cover letter --}}
        @if($application->cover_letter)
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title"><i class="bi bi-envelope-paper me-2 text-primary"></i>Cover Letter</h6>
            <p class="mb-0 text-secondary" style="white-space:pre-line">{{ $application->cover_letter }}</p>
        </div></div>
        @endif

        {{-- Screening answers --}}
        @if($application->answers->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title"><i class="bi bi-chat-left-text me-2 text-primary"></i>Your Answers</h6>
            @foreach($application->answers as $ans)
            <div class="mb-3">
                <div class="fw-semibold small">{{ $ans->question?->question }}</div>
                <div class="text-muted">{{ $ans->answer }}</div>
            </div>
            @endforeach
        </div></div>
        @endif

        {{-- Status timeline --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title"><i class="bi bi-activity me-2 text-primary"></i>Status Timeline</h6>
            <div class="timeline">
                <div class="timeline-item done">
                    <div class="fw-semibold">Applied</div>
                    <div class="text-muted small">{{ $application->applied_at?->format('d M Y, h:i A') }}</div>
                </div>
                @foreach($histories as $h)
                @php $isCurrent = $h->to_status === $lastStatus && $loop->last; @endphp
                <div class="timeline-item {{ $h->to_status === 'rejected' || $h->to_status === 'withdrawn' ? 'done' : ($isCurrent ? 'current' : 'done') }}">
                    <div class="fw-semibold">{{ Str::headline(str_replace('_', ' ', $h->to_status)) }}</div>
                    <div class="text-muted small">{{ ($h->changed_at ?? $h->created_at)?->format('d M Y, h:i A') }}</div>
                    @if($h->remarks)<div class="text-muted small fst-italic">"{{ $h->remarks }}"</div>@endif
                    @if($h->candidate_message)<div class="text-muted small">{{ $h->candidate_message }}</div>@endif
                    @if($h->changedBy)<div class="text-muted xsmall">by {{ $h->changedBy->name }}</div>@endif
                </div>
                @endforeach
                @if($histories->isEmpty())
                <div class="text-muted small">No further updates yet.</div>
                @endif
            </div>
        </div></div>

        {{-- Interviews --}}
        @if($application->interviews->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title"><i class="bi bi-camera-video me-2 text-primary"></i>Interviews</h6>
            @foreach($application->interviews as $iv)
            <div class="interview-item">
                <div class="interview-date"><div class="d">{{ $iv->scheduled_at->format('d') }}</div><div class="m">{{ $iv->scheduled_at->format('M') }}</div></div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold">{{ $iv->title ?: ucfirst(str_replace('_', ' ', $iv->type)) . ' Interview' }}</div>
                    <div class="text-muted small">{{ $iv->scheduled_at->format('h:i A') }} · {{ ucfirst(str_replace('_', ' ', $iv->type)) }}</div>
                    @if($iv->location)<div class="text-muted xsmall"><i class="bi bi-geo-alt me-1"></i>{{ $iv->location }}</div>@endif
                    @if($iv->interviewer_name)<div class="text-muted xsmall"><i class="bi bi-person me-1"></i>{{ $iv->interviewer_name }}</div>@endif
                    @if($iv->meeting_link)<a href="{{ $iv->meeting_link }}" target="_blank" rel="noopener" class="small fw-semibold"><i class="bi bi-box-arrow-up-right me-1"></i>Join meeting</a>@endif
                    @if($iv->instructions)<div class="text-muted xsmall mt-1"><i class="bi bi-info-circle me-1"></i>{{ $iv->instructions }}</div>@endif
                </div>
                <span class="status-badge status-{{ $iv->status }} flex-shrink-0"><i class="bi {{ $iv->status === 'completed' ? 'bi-check-circle' : ($iv->status === 'cancelled' || $iv->status === 'no_show' ? 'bi-x-circle' : 'bi-calendar-event') }}"></i>{{ ucfirst(str_replace('_', ' ', $iv->status)) }}</span>
            </div>
            @endforeach
        </div></div>
        @endif

        {{-- Offers --}}
        @if($application->offers->count())
        <div class="card"><div class="card-body">
            <h6 class="card-title"><i class="bi bi-envelope-check me-2 text-primary"></i>Offer Details</h6>
            @foreach($application->offers as $offer)
            <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="fw-semibold">{{ $offer->designation }}</div>
                        <div class="text-muted small">{{ $offer->employment_type ? ucfirst($offer->employment_type) . ' · ' : '' }}{{ $offer->salary_currency ?? 'Rs.' }}{{ number_format($offer->salary) }}{{ $offer->salary_period ? ' / ' . $offer->salary_period : '' }}</div>
                    </div>
                    <span class="status-badge status-{{ $offer->status }} flex-shrink-0"><i class="bi {{ $offer->status === 'accepted' ? 'bi-check-circle' : ($offer->status === 'declined' || $offer->status === 'expired' || $offer->status === 'revoked' ? 'bi-x-circle' : 'bi-envelope') }}"></i>{{ ucfirst($offer->status) }}</span>
                </div>
                <div class="row text-muted small g-2">
                    @if($offer->joining_date)<div class="col-auto"><i class="bi bi-calendar-event me-1"></i>Joining: {{ $offer->joining_date->format('d M Y') }}</div>@endif
                    @if($offer->valid_until)<div class="col-auto"><i class="bi bi-hourglass me-1"></i>Valid until: {{ $offer->valid_until->format('d M Y') }}</div>@endif
                    @if($offer->responded_at)<div class="col-auto"><i class="bi bi-reply me-1"></i>Responded: {{ $offer->responded_at->format('d M Y') }}</div>@endif
                </div>
                @if($offer->terms)<p class="text-muted small mt-2 mb-0" style="white-space:pre-line">{{ Str::limit($offer->terms, 300) }}</p>@endif
                @if($offer->status === 'sent')
                <form method="POST" action="{{ route('candidate.offers.respond', $offer) }}" class="mt-3">
                    @csrf
                    <div class="input-group mb-2" style="max-width:420px">
                        <input name="note" class="form-control form-control-sm" placeholder="Note to employer (optional)" maxlength="1000">
                    </div>
                    <div class="d-flex gap-2">
                        <button name="action" value="accept" class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Accept Offer</button>
                        <button name="action" value="decline" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Decline</button>
                    </div>
                </form>
                @endif
            </div>
            @endforeach
        </div></div>
        @endif
    </div>

    <div class="col-lg-4">
        {{-- Withdraw --}}
        @if(in_array($application->status, ['applied', 'in_review']))
        <div class="card mb-4 border-danger"><div class="card-body">
            <h6 class="card-title text-danger"><i class="bi bi-slash-circle me-2"></i>Withdraw Application</h6>
            <p class="text-muted small">You can withdraw while the application is still under review.</p>
            <form method="POST" action="{{ route('candidate.applications.withdraw', $application) }}" onsubmit="return confirm('Are you sure you want to withdraw this application?')">
                @csrf
                <button class="btn btn-outline-danger w-100"><i class="bi bi-slash-circle me-1"></i>Withdraw Application</button>
            </form>
        </div></div>
        @endif

        {{-- Job summary --}}
        <div class="card">
            <div class="card-body">
                <h6 class="card-title mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>Job Summary</h6>
                <div class="d-flex flex-column gap-2">
                    @if($application->job->experienceLevel?->name)<div class="d-flex justify-content-between"><span class="text-muted">Experience</span><strong>{{ $application->job->experienceLevel->name }}</strong></div>@endif
                    @if($application->job->vacancies)<div class="d-flex justify-content-between"><span class="text-muted">Vacancies</span><strong>{{ $application->job->vacancies }}</strong></div>@endif
                    @if($application->job->application_deadline)<div class="d-flex justify-content-between"><span class="text-muted">Deadline</span><strong>{{ $application->job->application_deadline->format('d M Y') }}</strong></div>@endif
                    @if($application->job->formatted_salary)<div class="d-flex justify-content-between"><span class="text-muted">Salary</span><strong>{{ $application->job->formatted_salary }}</strong></div>@endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
