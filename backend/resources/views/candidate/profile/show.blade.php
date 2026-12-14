@extends('layouts.dashboard')
@section('title', 'My Profile')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'My Profile')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Profile</li>
@endsection

@php
    $completion = (int) ($profile->profile_completion ?? 0);
    $visibilityMeta = [
        'public' => ['bi-globe2', 'Public', 'success'],
        'registered' => ['bi-people', 'Registered users', 'warning'],
        'private' => ['bi-lock', 'Private', 'secondary'],
    ];
    $vis = $visibilityMeta[$profile->profile_visibility ?? 'private'] ?? $visibilityMeta['private'];
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">My Profile</h4>
        <p class="text-muted mb-0">Manage how employers see you.</p>
    </div>
    <a href="{{ route('candidate.profile.edit') }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit Profile</a>
</div>

<div class="row g-4">
    {{-- Left column --}}
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="profile-avatar-lg mx-auto mb-3 d-flex align-items-center justify-content-center overflow-hidden"
                     style="{{ $user->avatar ? '' : 'background:linear-gradient(135deg,#7138ED,#2447F5);color:#fff;font-size:2.4rem;font-weight:800' }}">
                    @if($user->avatar)<img src="{{ asset('storage/'.$user->avatar) }}" alt="{{ $user->name }}" class="w-100 h-100" style="object-fit:cover">@else{{ strtoupper(substr($user->name, 0, 1)) }}@endif
                </div>
                <h5 class="mb-1">{{ $user->name }}</h5>
                <div class="text-muted mb-2">{{ $profile->headline ?: 'Job Seeker' }}</div>
                @if($profile->open_to_work)<span class="badge badge-soft-success mb-2"><i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>Open to work</span>@endif

                {{-- Completion ring --}}
                <div class="profile-completion-ring mx-auto mb-3">
                    <svg viewBox="0 0 36 36" style="width:90px;height:90px;transform:rotate(-90deg)">
                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#EEEAFE" stroke-width="3.4"/>
                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="url(#profGrad)" stroke-width="3.4"
                                stroke-linecap="round" stroke-dasharray="{{ $completion }} 100"/>
                        <defs><linearGradient id="profGrad" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#7138ED"/><stop offset="100%" stop-color="#2447F5"/>
                        </linearGradient></defs>
                    </svg>
                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                        <div class="fw-800 fs-5" style="color:#10113D">{{ $completion }}%</div>
                        <div class="text-muted" style="font-size:.65rem">complete</div>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2 text-start">
                    <div class="d-flex justify-content-between"><span class="text-muted">Visibility</span>
                        <span class="badge badge-soft-{{ $vis[2] }}"><i class="bi {{ $vis[0] }} me-1"></i>{{ $vis[1] }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Experience</span><strong>{{ $profile->total_experience_years ?? $profile->totalExperienceYears() }} yrs</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Work mode</span><strong>{{ $profile->preferred_work_mode ? ucfirst(str_replace('-', ' ', $profile->preferred_work_mode)) : '-' }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Expected salary</span><strong>{{ $profile->expected_salary ? 'Rs. ' . number_format($profile->expected_salary) : '-' }}</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Notice period</span><strong>{{ $profile->notice_period ?? '-' }}</strong></div>
                </div>
            </div>
        </div>

        {{-- Contact --}}
        <div class="card mt-4"><div class="card-body">
            <h6 class="mb-3"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Contact</h6>
            <div class="contact-row"><i class="bi bi-envelope"></i><span class="text-break">{{ $user->email }}</span></div>
            <div class="contact-row"><i class="bi bi-telephone"></i>{{ $user->phone ?? 'Not added' }}</div>
            <div class="contact-row"><i class="bi bi-geo-alt"></i>{{ $profile->current_location ?? 'Not added' }}</div>
            @if($profile->hometown ?? null)<div class="contact-row"><i class="bi bi-house"></i>{{ $profile->hometown }}</div>@endif
            @if($profile->linkedin_url)<div class="contact-row"><i class="bi bi-linkedin"></i><a href="{{ $profile->linkedin_url }}" target="_blank" rel="noopener">LinkedIn profile</a></div>@endif
            @if($profile->github_url)<div class="contact-row"><i class="bi bi-github"></i><a href="{{ $profile->github_url }}" target="_blank" rel="noopener">GitHub profile</a></div>@endif
            @if($profile->portfolio_url)<div class="contact-row"><i class="bi bi-globe"></i><a href="{{ $profile->portfolio_url }}" target="_blank" rel="noopener">Portfolio</a></div>@endif
        </div></div>

        {{-- Preferences summary --}}
        @if($profile->preferred_work_mode || $profile->notice_period || $profile->expected_salary)
        <div class="card mt-4"><div class="card-body">
            <h6 class="mb-3"><i class="bi bi-sliders me-2 text-primary"></i>Preferences</h6>
            <div class="d-flex flex-column gap-2">
                @if($profile->preferred_work_mode)<div class="d-flex justify-content-between"><span class="text-muted">Work mode</span><span class="badge badge-soft-primary">{{ ucfirst(str_replace('-', ' ', $profile->preferred_work_mode)) }}</span></div>@endif
                @if($profile->notice_period)<div class="d-flex justify-content-between"><span class="text-muted">Notice period</span><strong>{{ $profile->notice_period }}</strong></div>@endif
                @if($profile->total_experience_years)<div class="d-flex justify-content-between"><span class="text-muted">Experience</span><strong>{{ $profile->total_experience_years }} yrs</strong></div>@endif
            </div>
        </div></div>
        @endif
    </div>

    {{-- Right column --}}
    <div class="col-lg-8">
        {{-- About --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="card-title mb-0"><i class="bi bi-card-text me-2 text-primary"></i>About</h6>
            </div>
            <p class="mb-0 text-secondary" style="line-height:1.7">{{ $profile->about ?: 'Add a summary about yourself to stand out to employers.' }}</p>
        </div></div>

        {{-- Experience --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-briefcase me-2 text-primary"></i>Work Experience</h6>
                <span class="badge badge-soft-secondary">{{ $profile->experiences->count() }}</span>
            </div>
            @forelse($profile->experiences as $exp)
            <div class="doc-item">
                <div class="gradient-icon" style="width:42px;height:42px;font-size:1.1rem"><i class="bi bi-briefcase"></i></div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold">{{ $exp->job_title }}</div>
                    <div class="text-muted small">{{ $exp->company_name }}{{ $exp->location ? ' · ' . $exp->location : '' }}</div>
                    <div class="text-muted xsmall">{{ $exp->start_date?->format('M Y') }} — {{ $exp->is_current ? 'Present' : ($exp->end_date?->format('M Y') ?? '') }}</div>
                    @if($exp->description)<p class="small mt-1 mb-0 text-secondary">{{ Str::limit($exp->description, 180) }}</p>@endif
                </div>
            </div>
            @empty
            <div class="empty-state py-4"><i class="bi bi-briefcase"></i><p class="mb-0 small">No experience added yet.</p></div>
            @endforelse
        </div></div>

        {{-- Education --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-mortarboard me-2 text-primary"></i>Education</h6>
                <span class="badge badge-soft-secondary">{{ $profile->educations->count() }}</span>
            </div>
            @forelse($profile->educations as $edu)
            <div class="doc-item">
                <div class="gradient-icon" style="width:42px;height:42px;font-size:1.1rem"><i class="bi bi-mortarboard"></i></div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold">{{ $edu->degree }}</div>
                    <div class="text-muted small">{{ $edu->institution }}{{ $edu->field_of_study ? ' · ' . $edu->field_of_study : '' }}</div>
                    <div class="text-muted xsmall">{{ collect([$edu->start_year, $edu->end_year])->filter()->implode(' — ') }}{{ $edu->grade ? ' · ' . $edu->grade : '' }}</div>
                </div>
            </div>
            @empty
            <div class="empty-state py-4"><i class="bi bi-mortarboard"></i><p class="mb-0 small">No education added yet.</p></div>
            @endforelse
        </div></div>

        {{-- Skills --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-lightning-charge me-2 text-primary"></i>Skills</h6>
                <span class="badge badge-soft-secondary">{{ $profile->skills->count() }}</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @forelse($profile->skills as $skill)
                <span class="skill-chip lg">{{ $skill->name }}
                    @if($skill->pivot->proficiency ?? null)<span class="text-muted" style="font-weight:500">· {{ ucfirst($skill->pivot->proficiency) }}</span>@endif
                </span>
                @empty<span class="text-muted">No skills added.</span>@endforelse
            </div>
        </div></div>

        <div class="row g-4">
            {{-- Projects --}}
            <div class="col-md-6"><div class="card h-100"><div class="card-body">
                <h6 class="card-title mb-3"><i class="bi bi-kanban me-2 text-primary"></i>Projects</h6>
                @forelse($profile->projects as $proj)
                <div class="mb-3">
                    <div class="fw-semibold">{{ $proj->title }}</div>
                    @if($proj->description)<div class="text-muted small">{{ Str::limit($proj->description, 100) }}</div>@endif
                    <div class="d-flex gap-2 mt-1">
                        @if($proj->technologies)<span class="text-muted xsmall">{{ $proj->technologies }}</span>@endif
                        @if($proj->project_url)<a href="{{ $proj->project_url }}" target="_blank" rel="noopener" class="xsmall">Link</a>@endif
                    </div>
                </div>
                @empty<p class="text-muted small mb-0">No projects added.</p>@endforelse
            </div></div></div>

            {{-- Certifications --}}
            <div class="col-md-6"><div class="card h-100"><div class="card-body">
                <h6 class="card-title mb-3"><i class="bi bi-patch-check me-2 text-primary"></i>Certifications</h6>
                @forelse($profile->certifications as $cert)
                <div class="mb-3">
                    <div class="fw-semibold">{{ $cert->name }}</div>
                    <div class="text-muted small">{{ $cert->issuing_organization }}</div>
                    <div class="d-flex gap-2 mt-1">
                        @if($cert->issue_date)<span class="text-muted xsmall">Issued {{ $cert->issue_date->format('M Y') }}</span>@endif
                        @if($cert->credential_url)<a href="{{ $cert->credential_url }}" target="_blank" rel="noopener" class="xsmall">Verify</a>@endif
                    </div>
                </div>
                @empty<p class="text-muted small mb-0">No certifications added.</p>@endforelse
            </div></div></div>
        </div>

        {{-- Languages --}}
        @if($profile->languages->isNotEmpty())
        <div class="card mt-4"><div class="card-body">
            <h6 class="card-title mb-3"><i class="bi bi-translate me-2 text-primary"></i>Languages</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach($profile->languages as $lang)
                <span class="skill-chip lg">{{ $lang->language }}@if($lang->proficiency)<span class="text-muted" style="font-weight:500">· {{ ucfirst($lang->proficiency) }}</span>@endif</span>
                @endforeach
            </div>
        </div></div>
        @endif

        {{-- Documents --}}
        <div class="card mt-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-folder2-open me-2 text-primary"></i>Documents</h6>
                <a href="{{ route('candidate.resumes.index') }}" class="small fw-semibold">Manage</a>
            </div>
            @forelse($profile->documents->where('type', 'resume') as $doc)
            <div class="doc-item">
                <i class="bi bi-file-earmark-pdf-fill fs-4 text-danger"></i>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold text-truncate">{{ $doc->title }}</div>
                    <div class="text-muted xsmall text-truncate">{{ $doc->file_name }}</div>
                </div>
                @if($doc->is_primary)<span class="badge badge-soft-primary"><i class="bi bi-star-fill me-1"></i>Primary</span>@endif
                <a href="{{ route('candidate.resumes.documents.download', $doc) }}" class="btn btn-sm btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
            </div>
            @empty
            <div class="empty-state py-4"><i class="bi bi-folder2-open"></i><p class="mb-2 small">No documents uploaded.</p><a href="{{ route('candidate.resumes.index') }}" class="btn btn-outline-primary btn-sm">Upload Resume</a></div>
            @endforelse
        </div></div>
    </div>
</div>
@endsection
