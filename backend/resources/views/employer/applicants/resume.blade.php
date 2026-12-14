@extends('layouts.dashboard')
@section('title', 'Candidate Resume')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Candidate Resume')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.applicants.index') }}">Applicants</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.applicants.show', $application) }}">Application #{{ $application->id }}</a></li>
    <li class="breadcrumb-item active">Resume</li>
@endsection

@php
    $candidate = $application->candidate;
    $profile = $candidate?->candidateProfile;
    $resume = $application->resume;
    $data = [];
    if ($resume) {
        $raw = $resume->content;
        $data = is_array($raw) ? $raw : (json_decode($raw ?? '', true) ?: []);
    }
    $personal = $data['personal'] ?? [];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">{{ $candidate?->name ?? 'Candidate' }} — Resume</h4>
        <p class="text-muted mb-0">
            Applied for <strong>{{ $application->job?->title }}</strong> · {{ $application->applied_at?->format('d M Y') }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employer.applicants.show', $application) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <a href="{{ route('employer.applicants.resume.download', $application) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i>Download</a>
    </div>
</div>

@if($resume && !empty($data))
    {{-- Structured resume content --}}
    <div class="row g-4">
        <div class="col-lg-8">
            @if(!empty($data['summary']))
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Professional Summary</h6>
                <p class="mb-0 text-muted" style="white-space:pre-line">{{ $data['summary'] }}</p>
            </div></div>
            @endif

            @if(!empty($data['experience']))
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Experience</h6>
                @foreach($data['experience'] as $exp)
                <div class="mb-3 pb-3 border-bottom">
                    <div class="d-flex justify-content-between">
                        <div class="fw-semibold">{{ $exp['title'] ?? '' }}</div>
                        <div class="text-muted small">{{ trim(($exp['start'] ?? '').' – '.($exp['end'] ?? '')) ?: '-' }}</div>
                    </div>
                    <div class="text-muted small">{{ $exp['company'] ?? '' }}</div>
                    @if(!empty($exp['description']))<div class="small mt-1" style="white-space:pre-line">{{ $exp['description'] }}</div>@endif
                </div>
                @endforeach
            </div></div>
            @endif

            @if(!empty($data['education']))
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Education</h6>
                @foreach($data['education'] as $edu)
                <div class="mb-3 pb-3 border-bottom">
                    <div class="fw-semibold">{{ $edu['degree'] ?? '' }}</div>
                    <div class="text-muted small">
                        {{ collect([$edu['institution'] ?? '', $edu['field'] ?? '', $edu['year'] ?? ''])->filter()->implode(' · ') }}
                    </div>
                </div>
                @endforeach
            </div></div>
            @endif

            @if(!empty($data['projects']))
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Projects</h6>
                @foreach($data['projects'] as $proj)
                <div class="mb-3 pb-3 border-bottom">
                    <div class="fw-semibold">{{ $proj['title'] ?? '' }}</div>
                    @if(!empty($proj['description']))<div class="small text-muted" style="white-space:pre-line">{{ $proj['description'] }}</div>@endif
                    @if(!empty($proj['url']))<a href="{{ $proj['url'] }}" target="_blank" class="small">{{ $proj['url'] }}</a>@endif
                </div>
                @endforeach
            </div></div>
            @endif

            @if(!empty($data['certifications']))
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Certifications</h6>
                @foreach($data['certifications'] as $cert)
                <div class="mb-2">
                    <span class="fw-semibold">{{ $cert['name'] ?? '' }}</span>
                    <span class="text-muted small">
                        {{ collect([$cert['organization'] ?? '', $cert['year'] ?? ''])->filter()->implode(' · ') }}
                    </span>
                </div>
                @endforeach
            </div></div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Contact</h6>
                <div class="fw-semibold fs-5">{{ $personal['name'] ?? $candidate?->name }}</div>
                @if(!empty($personal['headline']))<div class="text-muted mb-2">{{ $personal['headline'] }}</div>@endif
                <div class="small">
                    @if(!empty($personal['email']))<div><i class="bi bi-envelope me-2"></i>{{ $personal['email'] }}</div>@endif
                    @if(!empty($personal['phone']))<div><i class="bi bi-telephone me-2"></i>{{ $personal['phone'] }}</div>@endif
                    @if(!empty($personal['location']))<div><i class="bi bi-geo-alt me-2"></i>{{ $personal['location'] }}</div>@endif
                    @if(!empty($personal['linkedin']))<div><i class="bi bi-linkedin me-2"></i><a href="{{ $personal['linkedin'] }}" target="_blank">LinkedIn</a></div>@endif
                    @if(!empty($personal['portfolio']))<div><i class="bi bi-globe me-2"></i><a href="{{ $personal['portfolio'] }}" target="_blank">Portfolio</a></div>@endif
                </div>
            </div></div>

            @if(!empty($data['skills']))
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Skills</h6>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($data['skills'] as $skill)
                        <span class="badge bg-light text-dark border">{{ is_array($skill) ? ($skill['name'] ?? json_encode($skill)) : $skill }}</span>
                    @endforeach
                </div>
            </div></div>
            @endif

            <div class="card"><div class="card-body">
                <h6 class="card-title">Resume Info</h6>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Title</span><span class="text-truncate ms-2">{{ $resume->title }}</span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Template</span><span>{{ $resume->template?->name ?? '-' }}</span></div>
                @if($resume->completeness !== null)<div class="d-flex justify-content-between mb-2"><span class="text-muted">Completeness</span><span>{{ $resume->completeness }}%</span></div>@endif
                <a href="{{ route('employer.applicants.resume.download', $application) }}" class="btn btn-outline-primary btn-sm w-100 mt-2"><i class="bi bi-download me-1"></i>Download</a>
            </div></div>
        </div>
    </div>
@elseif($profile)
    {{-- Fallback: render candidate profile data --}}
    <div class="row g-4">
        <div class="col-lg-8">
            @if($profile->about)
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">About</h6>
                <p class="mb-0 text-muted" style="white-space:pre-line">{{ $profile->about }}</p>
            </div></div>
            @endif
            @if($profile->career_objective)
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Career Objective</h6>
                <p class="mb-0 text-muted" style="white-space:pre-line">{{ $profile->career_objective }}</p>
            </div></div>
            @endif
            @if($profile->experiences->count())
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Experience</h6>
                @foreach($profile->experiences as $exp)
                <div class="mb-3 pb-3 border-bottom">
                    <div class="fw-semibold">{{ $exp->job_title }}</div>
                    <div class="text-muted small">{{ $exp->company_name }} · {{ $exp->start_date?->format('M Y') }} – {{ $exp->is_current ? 'Present' : $exp->end_date?->format('M Y') }}</div>
                    @if($exp->description)<div class="small mt-1 text-muted">{{ $exp->description }}</div>@endif
                </div>
                @endforeach
            </div></div>
            @endif
            @if($profile->educations->count())
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Education</h6>
                @foreach($profile->educations as $edu)
                <div class="mb-2">
                    <span class="fw-semibold">{{ $edu->degree }}</span>
                    <span class="text-muted small">{{ $edu->institution }}{{ $edu->end_year ? ' · '.$edu->end_year : '' }}</span>
                </div>
                @endforeach
            </div></div>
            @endif
        </div>
        <div class="col-lg-4">
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">Contact</h6>
                <div class="fw-semibold fs-5">{{ $candidate?->name }}</div>
                @if($profile->headline)<div class="text-muted mb-2">{{ $profile->headline }}</div>@endif
                <div class="small">
                    <div><i class="bi bi-envelope me-2"></i>{{ $candidate?->email }}</div>
                    @if($candidate?->phone)<div><i class="bi bi-telephone me-2"></i>{{ $candidate->phone }}</div>@endif
                    @if($profile->current_location)<div><i class="bi bi-geo-alt me-2"></i>{{ $profile->current_location }}</div>@endif
                </div>
            </div></div>
            @if($profile->skills->count())
            <div class="card"><div class="card-body">
                <h6 class="card-title">Skills</h6>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($profile->skills as $skill)
                        <span class="badge bg-light text-dark border">{{ $skill->name }}</span>
                    @endforeach
                </div>
            </div></div>
            @endif
        </div>
    </div>
@else
    <div class="card"><div class="card-body">
        <div class="empty-state py-5">
            <i class="bi bi-file-earmark-x"></i>
            <h5 class="fw-700">No resume available</h5>
            <p class="text-muted" style="max-width:440px;margin-left:auto;margin-right:auto">This candidate did not attach a resume to their application.
            You can still <a href="{{ route('employer.applicants.resume.download', $application) }}">try downloading</a> any attached document.</p>
            <a href="{{ route('employer.applicants.show', $application) }}" class="btn btn-outline-primary btn-sm">Back to Application</a>
        </div>
    </div></div>
@endif
@endsection
