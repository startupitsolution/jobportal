@extends('layouts.dashboard')
@section('title', 'Application Details')
@section('page_title', 'Application Details')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.applications.index') }}">Applications</a></li>
    <li class="breadcrumb-item active">#{{ $application->id }}</li>
@endsection

@php
    $statusLabels = [
        'applied' => 'Applied', 'in_review' => 'In Review', 'shortlisted' => 'Shortlisted',
        'interview_scheduled' => 'Interview', 'interviewed' => 'Interviewed', 'offered' => 'Offered',
        'hired' => 'Hired', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn',
    ];
    $candidate = $application->candidate;
    $profile = $candidate?->candidateProfile;
    $job = $application->job;
    $company = $job?->company;
    $resume = $application->resume;
    $resumeContent = null;
    if ($resume && $resume->content) {
        $resumeContent = is_string($resume->content) ? json_decode($resume->content, true) : $resume->content;
    }
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Application #{{ $application->id }}</h4>
    <a href="{{ route('admin.applications.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Applications</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Job summary --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="job-company-logo lg">
                    @if($company?->logo)<img src="{{ asset('storage/'.$company->logo) }}" alt="">
                    @else{{ strtoupper(substr($company?->name ?? 'C', 0, 1)) }}@endif
                </div>
                <div>
                    <h5 class="mb-0">{{ $job?->title ?? 'Unknown Job' }}</h5>
                    <div class="text-muted">{{ $company?->name ?? '—' }} · {{ $job?->location ?? '—' }}</div>
                    @if($job?->formatted_salary)<div class="text-muted small">{{ $job->formatted_salary }}</div>@endif
                </div>
                <div class="ms-auto">
                    <span class="status-badge status-{{ $application->status }}">{{ $statusLabels[$application->status] ?? str_replace('_', ' ', $application->status) }}</span>
                </div>
            </div>
            <div class="row text-center">
                <div class="col-md-3 col-6"><div class="info-label">Applied</div><div class="info-value">{{ $application->applied_at?->format('d M Y') ?? '—' }}</div></div>
                <div class="col-md-3 col-6"><div class="info-label">Reviewed</div><div class="info-value">{{ $application->reviewed_at?->format('d M Y') ?? '—' }}</div></div>
                <div class="col-md-3 col-6"><div class="info-label">Expected Salary</div><div class="info-value">{{ $application->expected_salary ? '₹'.number_format((float)$application->expected_salary) : '—' }}</div></div>
                <div class="col-md-3 col-6"><div class="info-label">Cover Letter</div><div class="info-value">{{ $application->cover_letter ? 'Provided' : '—' }}</div></div>
            </div>
        </div></div>

        @if($application->cover_letter)
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Cover Letter</h6>
            <p class="mb-0" style="white-space: pre-line">{{ $application->cover_letter }}</p>
        </div></div>
        @endif

        {{-- Screening answers --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Screening Answers</h6>
            @forelse($application->answers as $ans)
            <div class="mb-3 pb-3 border-bottom">
                <div class="fw-semibold small">{{ $ans->question?->question ?? 'Question #'.$ans->job_screening_question_id }}</div>
                <div class="text-muted">{{ $ans->answer ?: '—' }}</div>
            </div>
            @empty
            <p class="text-muted mb-0">No screening answers recorded.</p>
            @endforelse
        </div></div>

        {{-- Status history timeline --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Status History</h6>
            <div class="timeline">
                <div class="timeline-item current">
                    <div class="timeline-dot"></div>
                    <div>
                        <div class="fw-semibold">Applied</div>
                        <div class="text-muted small">{{ $application->applied_at?->format('d M Y, h:i A') }}</div>
                    </div>
                </div>
                @foreach($application->statusHistories as $h)
                <div class="timeline-item {{ $loop->last ? 'current' : 'done' }}">
                    <div class="timeline-dot"></div>
                    <div>
                        <div class="fw-semibold">
                            {{ ($h->from_status ? \Illuminate\Support\Str::headline($h->from_status).' → ' : '') . \Illuminate\Support\Str::headline($h->to_status) }}
                        </div>
                        <div class="text-muted small">{{ $h->created_at?->format('d M Y, h:i A') }}@if($h->changedBy?->name) · by {{ $h->changedBy->name }}@endif</div>
                        @if($h->remarks)<div class="text-muted small">{{ $h->remarks }}</div>@endif
                        @if($h->candidate_message)<div class="text-muted small fst-italic">Candidate: {{ $h->candidate_message }}</div>@endif
                    </div>
                </div>
                @endforeach
            </div>
        </div></div>

        {{-- Notes --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Internal Notes</h6>
            @forelse($application->notes as $note)
            <div class="mb-3 pb-3 border-bottom">
                <div class="d-flex justify-content-between">
                    <div class="fw-semibold small">{{ $note->author?->name ?? 'System' }}
                        @if($note->is_private)<span class="badge bg-warning-subtle text-warning ms-1">Private</span>@endif
                    </div>
                    <div class="text-muted xsmall">{{ $note->created_at?->format('d M Y, h:i A') }}</div>
                </div>
                <div>{{ $note->note }}</div>
            </div>
            @empty
            <p class="text-muted mb-0">No notes yet.</p>
            @endforelse
        </div></div>
    </div>

    <div class="col-lg-4">
        {{-- Candidate --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Candidate</h6>
            <div class="d-flex align-items-center gap-3 mb-3">
                @if($candidate?->avatar)
                    <img src="{{ asset('storage/'.$candidate->avatar) }}" class="avatar-md rounded-circle" alt="">
                @else
                    <span class="avatar-initials avatar-md rounded-circle">{{ strtoupper(substr($candidate?->name ?? '?', 0, 1)) }}</span>
                @endif
                <div>
                    <div class="fw-semibold">{{ $candidate?->name ?? 'Unknown' }}</div>
                    <div class="text-muted small">{{ $candidate?->email }}</div>
                    @if($candidate?->phone)<div class="text-muted small">{{ $candidate->phone }}</div>@endif
                </div>
            </div>
            @if($profile)
            <ul class="list-unstyled small mb-0">
                @if($profile->headline)<li class="mb-1"><i class="bi bi-briefcase me-2 text-muted"></i>{{ $profile->headline }}</li>@endif
                @if($profile->current_location)<li class="mb-1"><i class="bi bi-geo-alt me-2 text-muted"></i>{{ $profile->current_location }}</li>@endif
                @if($profile->expected_salary)<li class="mb-1"><i class="bi bi-cash-coin me-2 text-muted"></i>Expected: {{ $profile->salary_currency ?? '₹' }}{{ number_format((float)$profile->expected_salary) }}</li>@endif
                @if($profile->notice_period)<li class="mb-1"><i class="bi bi-hourglass-split me-2 text-muted"></i>Notice: {{ $profile->notice_period }}</li>@endif
                <li><i class="bi bi-circle-fill me-2 {{ $profile->open_to_work ? 'text-success' : 'text-muted' }}" style="font-size:.5rem;vertical-align:middle"></i>{{ $profile->open_to_work ? 'Open to work' : 'Not open to work' }}</li>
            </ul>
            @endif
        </div></div>

        {{-- Resume --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Resume</h6>
            @if($resume)
                <div class="fw-semibold mb-1">{{ $resume->title }}</div>
                <div class="text-muted small mb-2">
                    {{ $resume->template?->name ?? 'No template' }} ·
                    {{ $resume->is_draft ? 'Draft' : 'Complete' }} ·
                    {{ $resume->completeness ?? 0 }}% complete
                    @if($resume->is_primary)<span class="badge bg-primary ms-1">Primary</span>@endif
                </div>
                @if($resumeContent)
                <div class="small border rounded p-2 bg-light">
                    @if(!empty($resumeContent['personal']['name']))<div class="fw-semibold">{{ $resumeContent['personal']['name'] }}</div>@endif
                    @if(!empty($resumeContent['personal']['headline']))<div class="text-muted">{{ $resumeContent['personal']['headline'] }}</div>@endif
                    @if(!empty($resumeContent['summary']))<div class="mt-1">{{ \Illuminate\Support\Str::limit($resumeContent['summary'], 160) }}</div>@endif
                    @if(!empty($resumeContent['experience']) && is_array($resumeContent['experience']))
                        <div class="mt-2 text-muted">{{ count($resumeContent['experience']) }} experience entr{{ count($resumeContent['experience']) === 1 ? 'y' : 'ies' }}</div>
                    @endif
                    @if(!empty($resumeContent['skills']) && is_array($resumeContent['skills']))
                        <div class="mt-1">
                            @foreach(array_slice($resumeContent['skills'], 0, 8) as $skill)
                                <span class="badge bg-secondary-subtle text-secondary me-1">{{ $skill }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
                @endif
                <div class="text-muted xsmall mt-2">Updated {{ $resume->updated_at?->diffForHumans() }}</div>
            @elseif($candidate)
                <p class="text-muted mb-0">No builder resume attached to this application.</p>
            @else
                <p class="text-muted mb-0">—</p>
            @endif
        </div></div>

        {{-- Interviews --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Interviews</h6>
            @forelse($application->interviews as $iv)
            <div class="mb-3 pb-3 border-bottom">
                <div class="d-flex justify-content-between">
                    <div class="fw-semibold">{{ $iv->title ?: ucfirst(str_replace('_', ' ', $iv->type ?? 'Interview')) }}</div>
                    <span class="status-badge status-{{ $iv->status }}">{{ ucfirst($iv->status ?? 'scheduled') }}</span>
                </div>
                <div class="text-muted small">{{ $iv->scheduled_at?->format('d M Y, h:i A') }}@if($iv->timezone) ({{ $iv->timezone }})@endif</div>
                @if($iv->interviewer_name)<div class="text-muted small">Interviewer: {{ $iv->interviewer_name }}</div>@endif
                @if($iv->location)<div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>{{ $iv->location }}</div>@endif
                @if($iv->meeting_link)<a href="{{ $iv->meeting_link }}" target="_blank" class="small"><i class="bi bi-box-arrow-up-right me-1"></i>Meeting link</a>@endif
                @if($iv->instructions)<div class="text-muted small fst-italic mt-1">{{ $iv->instructions }}</div>@endif
            </div>
            @empty
            <p class="text-muted mb-0">No interviews scheduled.</p>
            @endforelse
        </div></div>

        {{-- Offer --}}
        @php $offer = $application->offer; @endphp
        <div class="card"><div class="card-body">
            <h6 class="card-title">Offer</h6>
            @if($offer)
            <div class="mb-2">
                <div class="fw-semibold">{{ $offer->designation }}</div>
                <div class="text-muted small">
                    {{ $offer->salary_currency ?? 'INR' }} {{ number_format((float) $offer->salary) }}
                    @if($offer->salary_period)/ {{ $offer->salary_period }}@endif
                </div>
                <div class="text-muted small">
                    Joining: {{ $offer->joining_date?->format('d M Y') ?? '—' }} ·
                    Valid until: {{ $offer->valid_until?->format('d M Y') ?? '—' }}
                </div>
                <span class="status-badge status-{{ $offer->status }}">{{ ucfirst($offer->status ?? 'draft') }}</span>
                @if($offer->responded_at)<div class="text-muted xsmall mt-1">Responded {{ $offer->responded_at->format('d M Y') }}</div>@endif
                @if($offer->offer_letter_path)
                    <div class="mt-2"><a href="{{ asset('storage/'.$offer->offer_letter_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-text me-1"></i>Offer Letter</a></div>
                @endif
            </div>
            @else
            <p class="text-muted mb-0">No offer created.</p>
            @endif
        </div></div>
    </div>
</div>
@endsection
