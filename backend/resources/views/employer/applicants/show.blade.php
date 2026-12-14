@extends('layouts.dashboard')
@section('title', 'Application Details')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Application Details')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.applicants.index') }}">Applicants</a></li>
    <li class="breadcrumb-item active">#{{ $application->id }}</li>
@endsection

@php
    $candidate = $application->candidate;
    $profile = $candidate?->candidateProfile;
    $statuses = ['applied','in_review','shortlisted','interview_scheduled','assessment','offered','hired','rejected','withdrawn'];
    $statusIcons = ['applied' => 'bi-inbox', 'in_review' => 'bi-search', 'shortlisted' => 'bi-star', 'interview_scheduled' => 'bi-calendar-event', 'assessment' => 'bi-clipboard-check', 'offered' => 'bi-send', 'hired' => 'bi-person-check', 'rejected' => 'bi-x-circle', 'withdrawn' => 'bi-box-arrow-left'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div class="d-flex align-items-center gap-3">
        @if($candidate?->avatar)
            <img src="{{ asset('storage/'.$candidate->avatar) }}" class="rounded-circle" width="52" height="52" style="object-fit:cover" alt="">
        @else
            <div class="candidate-avatar sm" style="width:52px;height:52px;font-size:1.3rem">{{ strtoupper(substr($candidate?->name ?? 'C',0,1)) }}</div>
        @endif
        <div>
            <h4 class="mb-0 fw-800">{{ $candidate?->name ?? 'Candidate' }}</h4>
            <div class="text-muted small">{{ $candidate?->email }} · Applied {{ $application->applied_at?->format('d M Y') }}</div>
        </div>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <span class="status-badge status-{{ $application->status }} fs-6"><i class="bi {{ $statusIcons[$application->status] ?? 'bi-tag' }}"></i> {{ str_replace('_',' ',$application->status) }}</span>
        <a href="{{ route('employer.applicants.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Job info --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Job Applied For</h6>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <a href="{{ route('employer.jobs.show', $application->job) }}" class="fw-semibold fs-5 text-decoration-none">{{ $application->job?->title }}</a>
                    <div class="text-muted">{{ $application->job?->company?->name }} · {{ $application->job?->location }}</div>
                </div>
                <div class="text-end text-muted small">
                    <div>Applied: {{ $application->applied_at?->format('d M Y, h:i A') }}</div>
                    @if($application->expected_salary)<div>Expected: ₹{{ number_format($application->expected_salary) }}</div>@endif
                </div>
            </div>
        </div></div>

        {{-- Cover letter --}}
        @if($application->cover_letter)
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Cover Letter</h6>
            <p class="mb-0 text-muted" style="white-space:pre-line">{{ $application->cover_letter }}</p>
        </div></div>
        @endif

        {{-- Screening answers --}}
        @if($application->answers->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Screening Answers</h6>
            @foreach($application->answers as $ans)
            <div class="mb-3">
                <div class="fw-semibold small">{{ $ans->question?->question }}</div>
                <div class="text-muted">{{ $ans->answer }}</div>
            </div>
            @endforeach
        </div></div>
        @endif

        {{-- Experience --}}
        @if($profile?->experiences->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Work Experience <span class="text-muted fw-normal small">({{ $profile->totalExperienceYears() }} yrs total)</span></h6>
            @foreach($profile->experiences as $exp)
            <div class="mb-3 pb-3 border-bottom">
                <div class="d-flex justify-content-between flex-wrap">
                    <div class="fw-semibold">{{ $exp->job_title }}</div>
                    <div class="text-muted small">{{ $exp->start_date?->format('M Y') }} – {{ $exp->is_current ? 'Present' : $exp->end_date?->format('M Y') }}</div>
                </div>
                <div class="text-muted small">{{ $exp->company_name }}{{ $exp->location ? ' · '.$exp->location : '' }}{{ $exp->employment_type ? ' · '.str_replace('_',' ',$exp->employment_type) : '' }}</div>
                @if($exp->description)<div class="small mt-1">{{ $exp->description }}</div>@endif
            </div>
            @endforeach
        </div></div>
        @endif

        {{-- Education --}}
        @if($profile?->educations->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Education</h6>
            @foreach($profile->educations as $edu)
            <div class="mb-3 pb-3 border-bottom">
                <div class="fw-semibold">{{ $edu->degree }}</div>
                <div class="text-muted small">{{ $edu->institution }}{{ $edu->field_of_study ? ' · '.$edu->field_of_study : '' }}{{ $edu->end_year ? ' · '.$edu->end_year : '' }}</div>
                @if($edu->grade)<div class="text-muted small">Grade: {{ $edu->grade }}</div>@endif
            </div>
            @endforeach
        </div></div>
        @endif

        {{-- Timeline --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Status Timeline</h6>
            <div class="timeline">
                <div class="timeline-item done">
                    <div>
                        <div class="fw-semibold"><i class="bi bi-inbox me-1 text-primary"></i>Applied</div>
                        <div class="text-muted small">{{ $application->applied_at?->format('d M Y, h:i A') }}</div>
                    </div>
                </div>
                @forelse($application->statusHistories as $h)
                <div class="timeline-item {{ $loop->last ? 'current' : 'done' }}">
                    <div>
                        <div class="fw-semibold">
                            {{ $h->from_status ? str_replace('_',' ',$h->from_status).' → ' : '' }}{{ str_replace('_',' ',$h->to_status) }}
                        </div>
                        <div class="text-muted small">
                            {{ $h->created_at?->format('d M Y, h:i A') }}
                            @if($h->changedBy?->name) · by {{ $h->changedBy->name }}@endif
                        </div>
                        @if($h->remarks)<div class="text-muted small fst-italic">"{{ $h->remarks }}"</div>@endif
                        @if($h->candidate_message)<div class="text-muted small">Message to candidate: {{ $h->candidate_message }}</div>@endif
                    </div>
                </div>
                @empty
                <div class="text-muted small">No status changes yet.</div>
                @endforelse
            </div>
        </div></div>
    </div>

    <div class="col-lg-4">
        {{-- Candidate summary --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0">Candidate</h6>
                @if($candidate && Route::has('employer.candidates.show'))
                <a href="{{ route('employer.candidates.show', $candidate) }}" class="small fw-semibold"><i class="bi bi-person-badge me-1"></i>Full Profile</a>
                @endif
            </div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Email</span><span class="text-truncate ms-2">{{ $candidate?->email ?? '-' }}</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Phone</span><span>{{ $candidate?->phone ?? '-' }}</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Location</span><span>{{ $profile?->current_location ?? '-' }}</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Headline</span><span class="text-truncate ms-2">{{ $profile?->headline ?? '-' }}</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Experience</span><span>{{ $profile ? $profile->totalExperienceYears().' yrs' : '-' }}</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Work mode</span><span>{{ $profile?->preferred_work_mode ? str_replace('_',' ',$profile->preferred_work_mode) : '-' }}</span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Notice period</span><span>{{ $profile?->notice_period ?? '-' }}</span></div>
            @if($profile?->linkedin_url || $profile?->portfolio_url)
            <div class="mt-3 d-flex gap-2">
                @if($profile->linkedin_url)<a href="{{ $profile->linkedin_url }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-linkedin"></i></a>@endif
                @if($profile->portfolio_url)<a href="{{ $profile->portfolio_url }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-globe"></i></a>@endif
            </div>
            @endif
        </div></div>

        {{-- Skills --}}
        @if($profile?->skills->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Skills</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach($profile->skills as $skill)
                <span class="skill-chip">
                    {{ $skill->name }}
                    @if($skill->pivot?->proficiency)<small class="text-muted">· {{ $skill->pivot->proficiency }}</small>@endif
                </span>
                @endforeach
            </div>
        </div></div>
        @endif

        {{-- Quick actions --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Quick Actions</h6>
            <div class="d-grid gap-2">
                @if(!in_array($application->status, ['rejected','withdrawn','hired']))
                <a href="{{ route('employer.interviews.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-calendar-plus me-1"></i>Schedule Interview</a>
                @endif
                @if(!in_array($application->status, ['offered','hired','rejected','withdrawn']))
                <a href="{{ route('employer.offers.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-award me-1"></i>Create Offer</a>
                @endif
                @if($candidate && Route::has('messages.start'))
                <a href="{{ route('messages.start', $candidate) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chat-dots me-1"></i>Message Candidate</a>
                @endif
            </div>
        </div></div>

        {{-- Status update --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Update Status</h6>
            <form method="POST" action="{{ route('employer.applicants.status', $application) }}">
                @csrf
                <div class="mb-2">
                    <select name="status" class="form-select" required>
                        @foreach($statuses as $s)
                            <option value="{{ $s }}" {{ $application->status === $s ? 'selected' : '' }}>{{ str_replace('_',' ',$s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <textarea name="note" class="form-control" rows="2" placeholder="Optional note (recorded in timeline)">{{ old('note') }}</textarea>
                </div>
                <button class="btn btn-primary w-100">Update Status</button>
            </form>
        </div></div>

        {{-- Resume --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Resume</h6>
            @if($application->resume)
                <p class="text-muted small mb-2">{{ $application->resume->title }}</p>
            @endif
            <div class="d-grid gap-2">
                <a href="{{ route('employer.applicants.resume', $application) }}" class="btn btn-outline-primary"><i class="bi bi-eye me-1"></i>View Resume</a>
                <a href="{{ route('employer.applicants.resume.download', $application) }}" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i>Download</a>
            </div>
        </div></div>

        {{-- Interviews --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="card-title mb-0">Interviews</h6>
                <a href="{{ route('employer.interviews.index') }}" class="small fw-semibold">Schedule</a>
            </div>
            @forelse($application->interviews as $iv)
            <div class="mb-3 pb-2 border-bottom">
                <div class="fw-semibold">{{ $iv->title ?? str_replace('_',' ',$iv->type).' Interview' }}</div>
                <div class="text-muted small">{{ $iv->scheduled_at?->format('d M Y, h:i A') }}</div>
                <div class="d-flex gap-1 mt-1 align-items-center">
                    @if($iv->meeting_link)<a href="{{ $iv->meeting_link }}" target="_blank" class="small"><i class="bi bi-box-arrow-up-right me-1"></i>Join</a>@endif
                    <span class="status-badge status-{{ $iv->status ?? 'scheduled' }}">{{ $iv->status ?? 'scheduled' }}</span>
                </div>
            </div>
            @empty
            <p class="text-muted small mb-0">No interviews scheduled.</p>
            @endforelse
        </div></div>

        {{-- Offers --}}
        @if($application->offer)
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Offer</h6>
            <div class="fw-semibold">{{ $application->offer->designation }}</div>
            <div class="text-muted small">{{ $application->offer->salary_currency ?? '₹' }}{{ number_format($application->offer->salary) }} · {{ $application->offer->salary_period ?? '' }}</div>
            <span class="status-badge status-{{ $application->offer->status }} mt-1 d-inline-block">{{ $application->offer->status }}</span>
            <a href="{{ route('employer.offers.show', $application->offer) }}" class="btn btn-sm btn-outline-primary mt-2 d-block">View Offer</a>
        </div></div>
        @else
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Offer</h6>
            <p class="text-muted small mb-2">No offer sent yet.</p>
            <a href="{{ route('employer.offers.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-award me-1"></i>Create Offer</a>
        </div></div>
        @endif

        {{-- Notes --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">Notes</h6>
            <form method="POST" action="{{ route('employer.applicants.notes', $application) }}" class="mb-3">
                @csrf
                <textarea name="note" class="form-control mb-2" rows="3" placeholder="Add an internal note..." required maxlength="3000">{{ old('note') }}</textarea>
                <button class="btn btn-sm btn-primary">Add Note</button>
            </form>
            <div class="notes-list">
                @forelse($application->notes->sortByDesc('created_at') as $note)
                <div class="border rounded p-2 mb-2">
                    <div class="d-flex justify-content-between">
                        <span class="fw-semibold small">{{ $note->author?->name ?? 'Team member' }}</span>
                        <span class="text-muted small">{{ $note->created_at?->diffForHumans() }}</span>
                    </div>
                    <div class="small mt-1" style="white-space:pre-line">{{ $note->note }}</div>
                </div>
                @empty
                <div class="empty-state py-3"><i class="bi bi-sticky"></i><p class="small mb-0">No notes yet.</p></div>
                @endforelse
            </div>
        </div></div>
    </div>
</div>
@endsection
