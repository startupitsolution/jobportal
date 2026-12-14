@extends('layouts.dashboard')
@section('title', $user->name)
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Candidate Profile')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.candidates.index') }}">Find Candidates</a></li>
<li class="breadcrumb-item active">{{ $user->name }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <a href="{{ route('employer.candidates.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to search</a>
    <div class="d-flex gap-2">
        @if(Route::has('messages.start'))
        <a href="{{ route('messages.start', $user) }}" class="btn btn-outline-primary"><i class="bi bi-chat-dots me-1"></i>Message</a>
        @endif
        @if($isSaved)
        <form method="POST" action="{{ route('employer.candidates.unsave', $user) }}" onsubmit="return confirm('Remove this candidate from your saved list?')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger"><i class="bi bi-bookmark-x me-1"></i>Unsave</button>
        </form>
        @else
        <form method="POST" action="{{ route('employer.candidates.save', $user) }}">
            @csrf
            <button class="btn btn-primary"><i class="bi bi-bookmark-plus me-1"></i>Save Candidate</button>
        </form>
        @endif
    </div>
</div>

<div class="row g-4">
    {{-- Left: profile details --}}
    <div class="col-lg-8">
        {{-- Header card --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex align-items-start gap-4">
                <div class="candidate-avatar" style="width:84px;height:84px;font-size:2rem;">
                    @if($user->avatar)<img src="{{ asset('storage/'.$user->avatar) }}" alt="">@else{{ strtoupper(substr($user->name,0,1)) }}@endif
                </div>
                <div class="flex-grow-1">
                    <h4 class="mb-1 fw-800">{{ $user->name }}</h4>
                    <div class="text-muted mb-2">{{ $profile->headline ?? 'Professional' }}</div>
                    <div class="d-flex flex-wrap gap-3 small text-muted mb-2">
                        @if($profile->current_location)<span><i class="bi bi-geo-alt me-1"></i>{{ $profile->current_location }}</span>@endif
                        @if($profile->total_experience_years)<span><i class="bi bi-briefcase me-1"></i>{{ $profile->total_experience_years }} yrs experience</span>@endif
                        @if($profile->preferred_work_mode)<span><i class="bi bi-laptop me-1"></i>{{ ucfirst($profile->preferred_work_mode) }}</span>@endif
                        @if($profile->notice_period)<span><i class="bi bi-clock me-1"></i>{{ str_replace('_',' ',$profile->notice_period) }} notice</span>@endif
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @if($profile->open_to_work)<span class="badge badge-soft-success"><i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>Open to work</span>@endif
                        @if($profile->expected_salary)<span class="badge badge-soft-secondary"><i class="bi bi-cash me-1"></i>Expected: {{ $profile->salary_currency ?? 'INR' }} {{ number_format($profile->expected_salary) }}</span>@endif
                        @if($profile->portfolio_url)<a href="{{ $profile->portfolio_url }}" target="_blank" class="badge badge-soft-info text-decoration-none"><i class="bi bi-globe me-1"></i>Portfolio</a>@endif
                        @if($profile->linkedin_url)<a href="{{ $profile->linkedin_url }}" target="_blank" class="badge badge-soft-info text-decoration-none"><i class="bi bi-linkedin me-1"></i>LinkedIn</a>@endif
                        @if($profile->github_url)<a href="{{ $profile->github_url }}" target="_blank" class="badge badge-soft-secondary text-decoration-none"><i class="bi bi-github me-1"></i>GitHub</a>@endif
                    </div>
                </div>
                @if($profile->profile_completion)<div class="text-end"><div class="small text-muted mb-1">Profile strength</div><span class="fw-bold">{{ $profile->profile_completion }}%</span></div>@endif
            </div>
        </div></div>

        {{-- About --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">About</h6>
            @if($profile->about)
                <p class="mb-0">{{ $profile->about }}</p>
            @elseif($profile->career_objective)
                <p class="mb-0">{{ $profile->career_objective }}</p>
            @else
                <p class="text-muted mb-0">No summary provided.</p>
            @endif
        </div></div>

        {{-- Skills --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Skills</h6>
            <div class="d-flex flex-wrap gap-2">
                @forelse($profile->skills as $skill)
                <span class="skill-chip">{{ $skill->name }}
                    @if($skill->pivot?->proficiency)<small class="text-muted">· {{ $skill->pivot->proficiency }}</small>@endif
                </span>
                @empty
                <p class="text-muted small mb-0">No skills listed.</p>
                @endforelse
            </div>
        </div></div>

        {{-- Experience --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Experience</h6>
            <div class="timeline">
                @forelse($profile->experiences as $exp)
                <div class="timeline-item mb-3">
                    <div class="d-flex justify-content-between flex-wrap">
                        <div>
                            <div class="fw-semibold">{{ $exp->job_title }}</div>
                            <div class="text-muted small">{{ $exp->company_name }}@if($exp->location) · {{ $exp->location }}@endif</div>
                        </div>
                        <div class="text-muted small">
                            {{ $exp->start_date?->format('M Y') }} – {{ $exp->is_current ? 'Present' : ($exp->end_date?->format('M Y') ?? '') }}
                        </div>
                    </div>
                    @if($exp->employment_type)<span class="badge bg-light text-dark border small">{{ str_replace('_',' ',$exp->employment_type) }}</span>@endif
                    @if($exp->description)<p class="small text-muted mt-1 mb-0">{{ $exp->description }}</p>@endif
                </div>
                @empty
                <p class="text-muted small mb-0">No work experience listed.</p>
                @endforelse
            </div>
        </div></div>

        {{-- Education --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Education</h6>
            <div class="timeline">
                @forelse($profile->educations as $edu)
                <div class="timeline-item mb-3">
                    <div class="d-flex justify-content-between flex-wrap">
                        <div>
                            <div class="fw-semibold">{{ $edu->degree }}</div>
                            <div class="text-muted small">{{ $edu->institution }}@if($edu->field_of_study) · {{ $edu->field_of_study }}@endif</div>
                        </div>
                        <div class="text-muted small">{{ $edu->start_year }} – {{ $edu->end_year ?? 'Present' }}</div>
                    </div>
                    @if($edu->grade)<div class="small text-muted">Grade: {{ $edu->grade }}</div>@endif
                </div>
                @empty
                <p class="text-muted small mb-0">No education listed.</p>
                @endforelse
            </div>
        </div></div>

        {{-- Projects --}}
        @if($profile->projects->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Projects</h6>
            @foreach($profile->projects as $project)
            <div class="mb-3">
                <div class="fw-semibold">{{ $project->title }}</div>
                @if($project->technologies)<div class="text-muted xsmall mb-1">{{ is_array($project->technologies) ? implode(', ', $project->technologies) : $project->technologies }}</div>@endif
                @if($project->description)<p class="small text-muted mb-0">{{ $project->description }}</p>@endif
                @if($project->project_url)<a href="{{ $project->project_url }}" target="_blank" class="xsmall">View project</a>@endif
            </div>
            @endforeach
        </div></div>
        @endif
    </div>

    {{-- Right sidebar --}}
    <div class="col-lg-4">
        {{-- Contact --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Contact & Preferences</h6>
            @if($profile->show_contact)
            <div class="d-flex justify-content-between mb-2 small"><span class="text-muted">Email</span><span>{{ $user->email }}</span></div>
            @if($user->phone)<div class="d-flex justify-content-between mb-2 small"><span class="text-muted">Phone</span><span>{{ $user->phone }}</span></div>@endif
            @else
            <p class="text-muted small mb-2">Contact details hidden. Use messaging to reach out.</p>
            @endif
            <hr>
            @if($profile->preferred_locations)<div class="mb-2"><div class="info-label">Preferred Locations</div><div class="info-value small">{{ is_array($profile->preferred_locations) ? implode(', ', $profile->preferred_locations) : $profile->preferred_locations }}</div></div>@endif
            @if($profile->current_salary)<div class="d-flex justify-content-between mb-1 small"><span class="text-muted">Current salary</span><span>{{ $profile->salary_currency ?? 'INR' }} {{ number_format($profile->current_salary) }}</span></div>@endif
        </div></div>

        {{-- Certifications --}}
        @if($profile->certifications->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Certifications</h6>
            @foreach($profile->certifications as $cert)
            <div class="mb-2">
                <div class="fw-semibold small">{{ $cert->name }}</div>
                <div class="text-muted xsmall">{{ $cert->issuing_organization }}@if($cert->issue_date) · {{ $cert->issue_date->format('M Y') }}@endif</div>
                @if($cert->credential_url)<a href="{{ $cert->credential_url }}" target="_blank" class="xsmall">View credential</a>@endif
            </div>
            @endforeach
        </div></div>
        @endif

        {{-- Languages --}}
        @if($profile->languages->count())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Languages</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach($profile->languages as $lang)
                <span class="badge bg-light text-dark border">{{ $lang->language }}@if($lang->proficiency) · {{ $lang->proficiency }}@endif</span>
                @endforeach
            </div>
        </div></div>
        @endif

        {{-- Actions --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">Actions</h6>
            <div class="d-grid gap-2">
                @if(Route::has('messages.start'))
                <a href="{{ route('messages.start', $user) }}" class="btn btn-primary"><i class="bi bi-chat-dots me-1"></i>Send Message</a>
                @endif
                @if($isSaved)
                <form method="POST" action="{{ route('employer.candidates.unsave', $user) }}" onsubmit="return confirm('Remove this candidate from your saved list?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger w-100"><i class="bi bi-bookmark-x me-1"></i>Remove from Saved</button>
                </form>
                @else
                <form method="POST" action="{{ route('employer.candidates.save', $user) }}">
                    @csrf
                    <button class="btn btn-outline-primary w-100"><i class="bi bi-bookmark-plus me-1"></i>Save Candidate</button>
                </form>
                @endif
            </div>
        </div></div>
    </div>
</div>
@endsection
