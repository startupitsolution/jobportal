@extends('layouts.website')
@section('title', $job->title . ' at ' . ($job->company?->name ?? 'Confidential'))
@section('meta_description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $job->description))), 155))

@php
    $jobUrl = route('jobs.show', $job);
    $company = $job->company;
    $companyVerified = $company?->verification_status === 'verified';
    $requiredSkills = $job->skills->filter(fn ($s) => $s->pivot?->is_required)->values();
    $preferredSkills = $job->skills->reject(fn ($s) => $s->pivot?->is_required)->values();
    $benefitList = is_array($job->benefits) ? $job->benefits : (json_decode($job->benefits ?? '[]', true) ?: []);
    $initials = strtoupper(substr($company?->name ?? 'C', 0, 1));
    $companyRating = $company?->reviews_count ? (float) $company->rating : null;

    // ── JobPosting JSON-LD (real data only) ──
    $jobTypeName = strtolower((string) ($job->jobType?->name ?? ''));
    $employmentType = match (true) {
        str_contains($jobTypeName, 'intern') => 'INTERN',
        str_contains($jobTypeName, 'part') => 'PART_TIME',
        str_contains($jobTypeName, 'contract') => 'CONTRACTOR',
        str_contains($jobTypeName, 'temporary') || str_contains($jobTypeName, 'temp') => 'TEMPORARY',
        str_contains($jobTypeName, 'freelance') => 'CONTRACTOR',
        str_contains($jobTypeName, 'full') => 'FULL_TIME',
        default => null,
    };
    $periodUnit = strtoupper($job->salary_period ?: 'yearly');
    $unitText = in_array($periodUnit, ['YEARLY', 'ANNUAL', 'YEAR'], true) ? 'YEAR'
        : (in_array($periodUnit, ['MONTHLY', 'MONTH'], true) ? 'MONTH'
        : (in_array($periodUnit, ['WEEKLY', 'WEEK'], true) ? 'WEEK'
        : (in_array($periodUnit, ['DAILY', 'DAY'], true) ? 'DAY' : 'HOUR')));
    $ld = [
        '@context' => 'https://schema.org',
        '@type' => 'JobPosting',
        'title' => $job->title,
        'description' => trim(preg_replace('/\s+/', ' ', strip_tags((string) $job->description))),
        'url' => $jobUrl,
        'datePosted' => $job->published_at?->toDateString(),
        'employmentType' => $employmentType,
        'jobLocation' => [
            '@type' => 'Place',
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => $job->location,
                'addressCountry' => $job->country?->name,
            ]),
        ],
        'hiringOrganization' => array_filter([
            '@type' => 'Organization',
            'name' => $company?->name,
            'sameAs' => $company?->website,
            'logo' => $company?->logo ? asset('storage/' . $company->logo) : null,
        ]),
    ];
    if ($job->application_deadline) $ld['validThrough'] = $job->application_deadline->toDateString();
    if ($job->salary_visible && $job->salary_min) {
        $ld['baseSalary'] = [
            '@type' => 'MonetaryAmount',
            'currency' => $job->salary_currency ?: 'INR',
            'value' => array_filter([
                '@type' => 'QuantitativeValue',
                'minValue' => (float) $job->salary_min,
                'maxValue' => $job->salary_max ? (float) $job->salary_max : null,
                'unitText' => $unitText,
            ]),
        ];
    }
    $ld = array_filter($ld, fn ($v) => $v !== null && $v !== '');
@endphp

@section('meta')
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
<div class="jp-page">
    <div class="container jp-container">

        {{-- ═══════════ BREADCRUMB ═══════════ --}}
        <nav aria-label="breadcrumb" class="jp-breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('jobs.index') }}">Jobs</a></li>
                @if($job->category)
                <li class="breadcrumb-item"><a href="{{ route('jobs.by-category', $job->category->slug) }}">{{ $job->category->name }}</a></li>
                @endif
                <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $job->title }}</li>
            </ol>
        </nav>

        {{-- ═══════════ JOB OVERVIEW CARD ═══════════ --}}
        <div class="jp-overview-card">
            <div class="jp-overview-top">
                <div class="jp-company-logo">
                    @if($company?->logo)
                        <img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }} logo">
                    @else
                        <div class="jp-logo-fallback" style="background: {{ \App\Support\CardArt::bg($company?->name ?? $job->title) }}">{{ $initials }}</div>
                    @endif
                </div>

                <div class="jp-overview-info">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h1 class="jp-job-title">{{ $job->title }}</h1>
                        @if($job->is_featured)<span class="jp-badge jp-badge-featured"><i class="bi bi-star-fill"></i> Featured</span>@endif
                    </div>
                    <div class="jp-company-line">
                        @if($company)
                            <a href="{{ route('companies.show', $company) }}" class="jp-company-name">{{ $company->name }}</a>
                        @else
                            <span class="jp-company-name">Confidential</span>
                        @endif
                        @if($companyVerified)<i class="bi bi-patch-check-fill jp-verified" title="Verified company"></i>@endif
                        @if($companyRating)
                            <span class="jp-rating"><i class="bi bi-star-fill"></i>{{ number_format($companyRating, 1) }} <span class="text-muted">({{ $company->reviews_count }} review{{ $company->reviews_count !== 1 ? 's' : '' }})</span></span>
                        @endif
                    </div>
                    <div class="jp-meta-row">
                        <span class="jp-meta"><i class="bi bi-geo-alt"></i>{{ $job->location }}</span>
                        @if($job->jobType?->name)<span class="jp-meta"><i class="bi bi-clock"></i>{{ $job->jobType->name }}</span>@endif
                        @if($job->workMode?->name)<span class="jp-meta"><i class="bi bi-laptop"></i>{{ $job->workMode->name }}</span>@endif
                        @if($job->experienceLevel?->name)<span class="jp-meta"><i class="bi bi-briefcase"></i>{{ $job->experienceLevel->name }}</span>@endif
                        @if($job->formatted_salary)<span class="jp-meta jp-salary"><i class="bi bi-currency-rupee"></i>{{ $job->formatted_salary }}</span>@endif
                        <span class="jp-meta"><i class="bi bi-calendar-check"></i>Posted {{ $job->published_at?->diffForHumans() }}</span>
                        @if($job->application_deadline)<span class="jp-meta jp-deadline"><i class="bi bi-calendar-x"></i>Apply by {{ $job->application_deadline->format('d M Y') }}</span>@endif
                    </div>
                    <div class="jp-flag-row">
                        @if($job->is_remote)<span class="jp-flag jp-flag-remote"><i class="bi bi-house-laptop"></i> Remote</span>@endif
                        @if($job->is_fresher_friendly)<span class="jp-flag jp-flag-fresh"><i class="bi bi-rocket-takeoff"></i> Fresher friendly</span>@endif
                        @if($job->is_internship)<span class="jp-flag jp-flag-intern"><i class="bi bi-mortarboard"></i> Internship</span>@endif
                        @if($job->vacancies)<span class="jp-flag jp-flag-open"><i class="bi bi-people"></i> {{ $job->vacancies }} opening{{ $job->vacancies > 1 ? 's' : '' }}</span>@endif
                        @if($job->applications_count)<span class="jp-flag"><i class="bi bi-person-check"></i> {{ number_format($job->applications_count) }} applicant{{ $job->applications_count !== 1 ? 's' : '' }}</span>@endif
                    </div>
                </div>

                <div class="jp-actions">
                    @if($hasApplied)
                        <span class="btn btn-success jp-btn-apply"><i class="bi bi-check-circle me-1"></i>Applied</span>
                    @elseif(!$job->is_open)
                        <span class="btn btn-secondary jp-btn-apply disabled">Applications closed</span>
                    @elseif(auth()->check())
                        <a href="#apply" class="btn btn-primary jp-btn-apply jp-apply-btn"><i class="bi bi-send me-1"></i>Apply Now</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary jp-btn-apply"><i class="bi bi-send me-1"></i>Apply Now</a>
                    @endif
                    <div class="jp-action-row">
                        @auth
                        <button class="btn btn-outline-primary jp-action-btn save-btn" data-job="{{ $job->id }}"
                                data-save-url="{{ route('jobs.save', $job) }}" data-unsave-url="{{ route('jobs.unsave', $job) }}"
                                data-saved="{{ $isSaved ? 'true' : 'false' }}" title="{{ $isSaved ? 'Unsave' : 'Save' }} job">
                            <i class="bi {{ $isSaved ? 'bi-bookmark-fill' : 'bi-bookmark' }}"></i><span>{{ $isSaved ? 'Saved' : 'Save' }}</span>
                        </button>
                        <button class="btn btn-outline-danger jp-action-btn" data-bs-toggle="modal" data-bs-target="#reportModal" title="Report job">
                            <i class="bi bi-flag"></i><span>Report</span>
                        </button>
                        @endauth
                        <button class="btn btn-outline-secondary jp-action-btn jp-share-btn" data-url="{{ $jobUrl }}" data-title="{{ $job->title }}" title="Share this job">
                            <i class="bi bi-share"></i><span>Share</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════ MAIN + SIDEBAR ═══════════ --}}
        <div class="row g-4 jp-body-row">
            <div class="col-lg-8">

                {{-- About the role --}}
                @if($job->description)
                <section class="jp-section-card">
                    <h2 class="jp-section-title"><i class="bi bi-briefcase"></i> About the role</h2>
                    <div class="jp-description">{!! nl2br(e($job->description)) !!}</div>
                </section>
                @endif

                {{-- Key responsibilities --}}
                @if($job->responsibilities)
                <section class="jp-section-card">
                    <h2 class="jp-section-title"><i class="bi bi-list-check"></i> Key responsibilities</h2>
                    <div class="jp-description">{!! nl2br(e($job->responsibilities)) !!}</div>
                </section>
                @endif

                {{-- Eligibility --}}
                @if($job->eligibility_criteria)
                <section class="jp-section-card">
                    <h2 class="jp-section-title"><i class="bi bi-mortarboard"></i> Eligibility criteria</h2>
                    <div class="jp-description">{!! nl2br(e($job->eligibility_criteria)) !!}</div>
                </section>
                @endif

                {{-- Skills --}}
                @if($job->skills->count())
                <section class="jp-section-card">
                    <h2 class="jp-section-title"><i class="bi bi-stars"></i> Skills</h2>
                    @if($requiredSkills->count())
                        <div class="jp-skills-group">
                            <div class="jp-skills-label"><i class="bi bi-check-circle-fill text-danger"></i> Required skills</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($requiredSkills as $skill)
                                <span class="jp-skill-chip jp-skill-required">{{ $skill->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if($preferredSkills->count())
                        <div class="jp-skills-group">
                            <div class="jp-skills-label"><i class="bi bi-plus-circle-fill text-primary"></i> Preferred skills</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($preferredSkills as $skill)
                                <span class="jp-skill-chip">{{ $skill->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>
                @endif

                {{-- Benefits --}}
                @if(count($benefitList))
                <section class="jp-section-card">
                    <h2 class="jp-section-title"><i class="bi bi-gift"></i> Benefits &amp; perks</h2>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($benefitList as $benefit)
                        <span class="jp-benefit-chip"><i class="bi bi-check2"></i>{{ is_array($benefit) ? ($benefit['name'] ?? $benefit['title'] ?? json_encode($benefit)) : $benefit }}</span>
                        @endforeach
                    </div>
                </section>
                @endif

                {{-- Employment information --}}
                @php
                    $empRows = array_filter([
                        'Role' => $job->title,
                        'Department' => $job->department?->name,
                        'Designation' => $job->designation?->name,
                        'Industry' => $job->industry?->name ?? $company?->industry?->name,
                        'Employment type' => $job->jobType?->name,
                        'Work mode' => $job->workMode?->name,
                        'Experience' => $job->experienceLevel?->name,
                        'Qualification' => $job->qualification?->name,
                        'Category' => $job->category?->name,
                        'Sub-category' => $job->subcategory?->name,
                        'Location' => $job->location,
                        'Country' => $job->country?->name,
                        'Salary' => $job->formatted_salary ?? ($job->salary_visible ? null : 'Not disclosed'),
                        'Vacancies' => $job->vacancies,
                        'Posted on' => $job->published_at?->format('d M Y'),
                        'Application deadline' => $job->application_deadline?->format('d M Y'),
                    ], fn ($v) => $v !== null && $v !== '' && $v !== '—');
                @endphp
                @if(count($empRows))
                <section class="jp-section-card">
                    <h2 class="jp-section-title"><i class="bi bi-info-circle"></i> Employment information</h2>
                    <dl class="jp-emp-grid">
                        @foreach($empRows as $label => $value)
                        <div class="jp-emp-item">
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                        @endforeach
                    </dl>
                </section>
                @endif

                {{-- Fraud notice --}}
                <div class="jp-fraud-notice" role="note">
                    <i class="bi bi-shield-check"></i>
                    <div>
                        <strong>Stay safe while applying.</strong>
                        Legitimate employers never ask for money, banking details, or passwords during recruitment.
                        Verify the company profile and report suspicious listings.
                    </div>
                </div>

                {{-- Apply --}}
                <section class="jp-section-card jp-apply-card" id="apply">
                    <h2 class="jp-section-title"><i class="bi bi-send"></i> Apply for this position</h2>
                    @auth
                        @if($hasApplied)
                            <div class="alert alert-success mb-0"><i class="bi bi-check-circle-fill me-2"></i>You've already applied. Track your application from your <a href="{{ route('candidate.applications.index') }}">dashboard</a>.</div>
                        @elseif(!$job->is_open)
                            <div class="alert alert-warning mb-0">This job is no longer accepting applications.</div>
                        @else
                            <form method="POST" action="{{ route('jobs.apply', $job) }}" enctype="multipart/form-data">
                                @csrf

                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Your Resume</label>
                                    @php $resumes = auth()->user()->resumes; @endphp
                                    @if($resumes->count())
                                        @foreach($resumes as $resume)
                                        <label class="resume-select">
                                            <input type="radio" name="resume_id" value="{{ $resume->id }}" {{ $resume->is_primary ? 'checked' : '' }}>
                                            <div>
                                                <strong>{{ $resume->title }}</strong>
                                                @if($resume->is_primary)<span class="badge bg-primary ms-2">Primary</span>@endif
                                                <div class="text-muted small">Updated {{ $resume->updated_at->diffForHumans() }}</div>
                                            </div>
                                        </label>
                                        @endforeach
                                    @else
                                        <div class="alert alert-info small">No saved resume. Upload one below or <a href="{{ route('candidate.resume-builder.index') }}">create one with our resume builder</a>.</div>
                                    @endif

                                    <div class="mt-3">
                                        <label class="form-label small">Or upload a new resume (PDF/DOC, max 5MB)</label>
                                        <input type="file" name="resume_document" class="form-control" accept=".pdf,.doc,.docx">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Cover Letter <span class="text-muted fw-normal">(optional)</span></label>
                                    <textarea name="cover_letter" class="form-control" rows="5" maxlength="5000"
                                        placeholder="Tell the employer why you're a great fit..."></textarea>
                                    <div class="form-text">A strong cover letter improves your chances by 40%.</div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Expected Salary <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="number" name="expected_salary" class="form-control" min="0" placeholder="e.g. 800000">
                                </div>

                                @if($job->screeningQuestions->count())
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Screening Questions</label>
                                    @foreach($job->screeningQuestions as $q)
                                    <div class="mb-3">
                                        <label class="form-label">{{ $q->question }} @if($q->is_required)<span class="text-danger">*</span>@endif</label>
                                        @if($q->type === 'yes_no')
                                            <select name="answers[{{ $q->id }}]" class="form-select" {{ $q->is_required ? 'required' : '' }}>
                                                <option value="">Select</option><option value="yes">Yes</option><option value="no">No</option>
                                            </select>
                                        @elseif($q->type === 'mcq' && $q->options)
                                            <select name="answers[{{ $q->id }}]" class="form-select" {{ $q->is_required ? 'required' : '' }}>
                                                <option value="">Select</option>
                                                @foreach(json_decode($q->options, true) ?? [] as $opt)<option value="{{ $opt }}">{{ $opt }}</option>@endforeach
                                            </select>
                                        @elseif($q->type === 'number')
                                            <input type="number" name="answers[{{ $q->id }}]" class="form-control" {{ $q->is_required ? 'required' : '' }}>
                                        @else
                                            <textarea name="answers[{{ $q->id }}]" class="form-control" rows="2" {{ $q->is_required ? 'required' : '' }}></textarea>
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                                @endif

                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="bi bi-send me-1"></i>Submit Application
                                </button>
                            </form>
                        @endif
                    @else
                        <div class="alert alert-light border d-flex justify-content-between align-items-center mb-0 flex-wrap gap-2">
                            <div><strong>Sign in to apply</strong><div class="text-muted small">It takes less than a minute</div></div>
                            <a href="{{ route('login') }}" class="btn btn-primary">Sign In</a>
                        </div>
                        <div class="text-center mt-3">
                            <a href="{{ route('register') }}" class="text-link small">Don't have an account? Create one free</a>
                        </div>
                    @endauth
                </section>

                {{-- Similar jobs --}}
                @if($similarJobs->count())
                <section class="jp-section-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="jp-section-title mb-0"><i class="bi bi-collection"></i> Similar jobs</h2>
                        <a href="{{ route('jobs.index') }}" class="text-link small">Browse all jobs →</a>
                    </div>
                    <div class="row g-3">
                        @foreach($similarJobs as $similar)
                            @include('website.jobs.partials.card', ['job' => $similar, 'cardCol' => 'col-md-6'])
                        @endforeach
                    </div>
                </section>
                @endif
            </div>

            {{-- ═══ SIDEBAR ═══ --}}
            <div class="col-lg-4">
                <div class="jp-sidebar">

                    {{-- Company overview --}}
                    @if($company)
                    <div class="jp-side-card">
                        <h3 class="jp-side-title">Company overview</h3>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="jp-side-logo">
                                @if($company->logo)
                                    <img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }} logo">
                                @else
                                    <div class="jp-logo-fallback sm" style="background: {{ \App\Support\CardArt::bg($company->name) }}">{{ strtoupper(substr($company->name, 0, 1)) }}</div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <a href="{{ route('companies.show', $company) }}" class="fw-bold text-dark d-block text-truncate">{{ $company->name }}</a>
                                <div class="text-muted small text-truncate">{{ $company->industry?->name ?? 'Company' }}</div>
                                @if($companyVerified)<span class="jp-badge jp-badge-verified"><i class="bi bi-patch-check-fill"></i> Verified</span>@endif
                            </div>
                        </div>
                        @if($company->description)
                            <p class="jp-side-desc">{{ \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($company->description))), 220) }}</p>
                        @endif
                        <ul class="jp-side-facts">
                            @if($company->headquarters)<li><i class="bi bi-geo-alt"></i><span>{{ $company->headquarters }}</span></li>@endif
                            @if($company->company_size)<li><i class="bi bi-people"></i><span>{{ $company->company_size }} employees</span></li>@endif
                            @if($company->established_year)<li><i class="bi bi-calendar3"></i><span>Founded {{ $company->established_year }}</span></li>@endif
                            @if($company->reviews_count)<li><i class="bi bi-star-fill text-warning"></i><span>{{ number_format($company->reviews_count) }} review{{ $company->reviews_count !== 1 ? 's' : '' }}</span></li>@endif
                        </ul>
                        <div class="d-grid gap-2 mt-3">
                            <a href="{{ route('companies.show', $company) }}" class="btn btn-outline-primary btn-sm">View company profile</a>
                            @if($company->website)
                                <a href="{{ $company->website }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm"><i class="bi bi-globe me-1"></i>{{ parse_url($company->website, PHP_URL_HOST) ?: 'Visit website' }}</a>
                            @endif
                        </div>
                    </div>
                    @endif

                    {{-- Job summary --}}
                    <div class="jp-side-card">
                        <h3 class="jp-side-title">Job summary</h3>
                        <dl class="jp-summary-list">
                            @if($job->category)<div><dt>Category</dt><dd>{{ $job->category->name }}</dd></div>@endif
                            @if($job->subcategory)<div><dt>Sub-category</dt><dd>{{ $job->subcategory->name }}</dd></div>@endif
                            @if($job->industry?->name || $company?->industry?->name)<div><dt>Industry</dt><dd>{{ $job->industry?->name ?? $company?->industry?->name }}</dd></div>@endif
                            @if($job->department?->name)<div><dt>Department</dt><dd>{{ $job->department->name }}</dd></div>@endif
                            @if($job->designation?->name)<div><dt>Designation</dt><dd>{{ $job->designation->name }}</dd></div>@endif
                            @if($job->jobType?->name)<div><dt>Employment type</dt><dd>{{ $job->jobType->name }}</dd></div>@endif
                            @if($job->workMode?->name)<div><dt>Work mode</dt><dd>{{ $job->workMode->name }}</dd></div>@endif
                            @if($job->experienceLevel?->name)<div><dt>Experience</dt><dd>{{ $job->experienceLevel->name }}</dd></div>@endif
                            @if($job->qualification?->name)<div><dt>Qualification</dt><dd>{{ $job->qualification->name }}</dd></div>@endif
                            <div><dt>Location</dt><dd>{{ $job->location }}</dd></div>
                            <div><dt>Salary</dt><dd>{{ $job->formatted_salary ?? 'Not disclosed' }}</dd></div>
                            @if($job->vacancies)<div><dt>Vacancies</dt><dd>{{ $job->vacancies }}</dd></div>@endif
                            @if($job->published_at)<div><dt>Posted</dt><dd>{{ $job->published_at->format('d M Y') }}</dd></div>@endif
                            @if($job->application_deadline)<div><dt>Deadline</dt><dd>{{ $job->application_deadline->format('d M Y') }}</dd></div>@endif
                            <div><dt>Applicants</dt><dd>{{ number_format($job->applications_count) }}</dd></div>
                        </dl>
                    </div>

                    {{-- Safety --}}
                    <div class="jp-side-card jp-safety-card">
                        <h3 class="jp-side-title"><i class="bi bi-shield-check text-success"></i> Job safety</h3>
                        <p class="jp-side-desc small mb-2">We verify employers and monitor listings. Never pay money to apply or share OTPs/bank details.</p>
                        @auth
                        <button class="btn btn-outline-danger btn-sm w-100" data-bs-toggle="modal" data-bs-target="#reportModal"><i class="bi bi-flag me-1"></i>Report this job</button>
                        @else
                        <a href="{{ route('login') }}" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-flag me-1"></i>Report this job</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══ MOBILE STICKY APPLY BAR ═══ --}}
<div class="jp-sticky-apply-spacer d-lg-none"></div>
<div class="jp-sticky-apply d-lg-none">
    <div class="jp-sticky-apply-info">
        <div class="fw-bold text-truncate" style="max-width: 130px">{{ $job->title }}</div>
        <div class="small text-muted">{{ $job->formatted_salary ?? 'Salary not disclosed' }}</div>
    </div>
    @auth
        @if($hasApplied)
            <span class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Applied</span>
        @elseif(!$job->is_open)
            <span class="btn btn-secondary btn-sm disabled">Closed</span>
        @else
            <a href="#apply" class="btn btn-primary btn-sm jp-apply-btn"><i class="bi bi-send me-1"></i>Apply Now</a>
        @endif
        <button class="btn btn-outline-primary btn-sm save-btn" data-job="{{ $job->id }}"
                data-save-url="{{ route('jobs.save', $job) }}" data-unsave-url="{{ route('jobs.unsave', $job) }}"
                data-saved="{{ $isSaved ? 'true' : 'false' }}" title="Save job">
            <i class="bi {{ $isSaved ? 'bi-bookmark-fill' : 'bi-bookmark' }}"></i>
        </button>
    @else
        <a href="{{ route('login') }}" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i>Apply</a>
    @endauth
</div>

{{-- Report modal --}}
@auth
<div class="modal fade" id="reportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('jobs.report', $job) }}">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Report this job</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Reason</label>
                        <select name="reason" class="form-select" required>
                            <option value="">Select a reason</option>
                            <option value="spam">Spam or scam</option>
                            <option value="fake">Fake job posting</option>
                            <option value="inappropriate">Inappropriate content</option>
                            <option value="expired">Already filled/expired</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Details <span class="text-muted">(optional)</span></label>
                        <textarea name="details" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endauth
@endsection

@push('styles')
<style>
/* ── Page shell ── */
.jp-page { padding: 1.5rem 0 3rem; }
.jp-container { max-width: 1200px; }
.jp-breadcrumb { margin-bottom: 1rem; }
.jp-breadcrumb .breadcrumb { font-size: .82rem; }
.jp-breadcrumb .breadcrumb-item a { color: var(--text-secondary); }
.jp-breadcrumb .breadcrumb-item.active { color: var(--text-secondary); max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* ── Overview card ── */
.jp-overview-card {
    background: #fff; border: 1px solid var(--border); border-radius: 16px;
    padding: 1.5rem; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem;
}
.jp-overview-top { display: flex; gap: 1.25rem; align-items: flex-start; }
.jp-company-logo { flex-shrink: 0; }
.jp-company-logo img, .jp-side-logo img {
    width: 76px; height: 76px; border-radius: 16px; object-fit: contain;
    background: var(--gradient-soft); padding: 8px; border: 1px solid var(--border);
}
.jp-side-logo img { width: 56px; height: 56px; border-radius: 12px; }
.jp-logo-fallback {
    width: 76px; height: 76px; border-radius: 16px; color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 1.9rem; font-family: var(--font-display);
}
.jp-logo-fallback.sm { width: 56px; height: 56px; border-radius: 12px; font-size: 1.4rem; }

.jp-overview-info { flex: 1; min-width: 0; }
.jp-job-title {
    font-size: clamp(1.5rem, 2.8vw, 1.9rem); font-weight: 800;
    letter-spacing: -.02em; line-height: 1.2; margin: 0;
    overflow-wrap: break-word;
}
.jp-company-line { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; margin-top: .35rem; }
.jp-company-name { font-size: 1.05rem; font-weight: 600; color: var(--text-primary); }
.jp-verified { color: var(--primary); font-size: 1.1rem; }
.jp-rating { font-size: .85rem; font-weight: 600; color: #B45309; }
.jp-rating i { color: #F59E0B; font-size: .75rem; }

.jp-meta-row { display: flex; flex-wrap: wrap; gap: .35rem 1.1rem; margin-top: .7rem; font-size: .88rem; color: var(--text-secondary); }
.jp-meta i { color: var(--primary); margin-right: .3rem; }
.jp-salary { color: #15803D; font-weight: 700; }
.jp-deadline { color: #DC2626; font-weight: 600; }

.jp-flag-row { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .7rem; }
.jp-flag {
    display: inline-flex; align-items: center; gap: .3rem;
    font-size: .78rem; font-weight: 600; padding: .25rem .65rem; border-radius: 999px;
    background: #EEF0F9; color: var(--text-secondary);
}
.jp-flag i { font-size: .75rem; }
.jp-flag-remote { background: rgba(36,71,245,.1); color: var(--primary); }
.jp-flag-fresh { background: rgba(22,163,74,.12); color: #15803D; }
.jp-flag-intern { background: rgba(245,158,11,.14); color: #B45309; }
.jp-flag-open { background: rgba(34,197,94,.12); color: #15803D; }

.jp-badge {
    display: inline-flex; align-items: center; gap: .25rem;
    font-size: .72rem; font-weight: 700; padding: .2rem .6rem; border-radius: 999px;
}
.jp-badge-featured { background: linear-gradient(135deg,#F59E0B,#F97316); color: #fff; }
.jp-badge-verified { background: rgba(36,71,245,.1); color: var(--primary); }

/* ── Actions ── */
.jp-actions { flex-shrink: 0; display: flex; flex-direction: column; align-items: stretch; gap: .6rem; min-width: 170px; }
.jp-btn-apply { height: 46px; font-size: .95rem; display: inline-flex; align-items: center; justify-content: center; }
.jp-action-row { display: flex; gap: .5rem; }
.jp-action-btn {
    flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: .35rem;
    font-size: .82rem; padding: .5rem .6rem; border-radius: 10px; white-space: nowrap;
}
.jp-action-btn i { font-size: .95rem; }
/* Global .save-btn is position:absolute for card layouts — neutralize here */
.jp-overview-card .save-btn, .jp-sticky-apply .save-btn { position: static; }

/* ── Body sections ── */
.jp-body-row { align-items: flex-start; }
.jp-section-card {
    background: #fff; border: 1px solid var(--border); border-radius: 14px;
    padding: 1.4rem 1.5rem; margin-bottom: 1.25rem; box-shadow: var(--shadow-sm);
}
.jp-section-title {
    font-size: 1.05rem; font-weight: 700; margin: 0 0 1rem;
    display: flex; align-items: center; gap: .5rem;
}
.jp-section-title i { color: var(--primary); font-size: 1.1rem; }
.jp-description { line-height: 1.75; color: var(--text-primary); font-size: .95rem; }
.jp-description p { margin-bottom: .8rem; }

.jp-skills-group { margin-bottom: 1rem; }
.jp-skills-group:last-child { margin-bottom: 0; }
.jp-skills-label { font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--text-secondary); margin-bottom: .5rem; }
.jp-skill-chip {
    display: inline-flex; align-items: center; font-size: .85rem; font-weight: 500;
    background: var(--gradient-soft); color: var(--secondary); border-radius: 8px;
    padding: .35rem .8rem;
}
.jp-skill-required { background: rgba(220,38,38,.08); color: #DC2626; }
.jp-benefit-chip {
    display: inline-flex; align-items: center; gap: .4rem;
    background: rgba(36,71,245,.08); color: var(--primary);
    border-radius: 8px; padding: .4rem .8rem; font-size: .85rem; font-weight: 500;
}
.jp-benefit-chip i { color: var(--success); font-weight: 700; }

/* ── Employment info grid ── */
.jp-emp-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: .8rem 1.5rem; margin: 0;
}
.jp-emp-item { border-bottom: 1px solid #F1F2F8; padding-bottom: .6rem; }
.jp-emp-item dt { font-size: .75rem; text-transform: uppercase; letter-spacing: .05em; color: var(--text-secondary); font-weight: 600; }
.jp-emp-item dd { margin: 0; font-weight: 600; font-size: .92rem; color: var(--text-primary); }

/* ── Fraud notice ── */
.jp-fraud-notice {
    display: flex; gap: .8rem; align-items: flex-start;
    background: #FFF8E6; border: 1px solid #FDE9B8; color: #92400E;
    border-radius: 12px; padding: .9rem 1.1rem; font-size: .85rem;
    margin-bottom: 1.25rem;
}
.jp-fraud-notice i { color: #D97706; font-size: 1.2rem; flex-shrink: 0; margin-top: .1rem; }

/* ── Sidebar ── */
.jp-sidebar { position: sticky; top: 90px; display: flex; flex-direction: column; gap: 1rem; }
.jp-side-card {
    background: #fff; border: 1px solid var(--border); border-radius: 14px;
    padding: 1.25rem; box-shadow: var(--shadow-sm);
}
.jp-side-title {
    font-size: .95rem; font-weight: 700; margin: 0 0 .9rem;
    display: flex; align-items: center; gap: .4rem;
}
.jp-side-desc { font-size: .85rem; color: var(--text-secondary); line-height: 1.6; margin-bottom: .8rem; }
.jp-side-facts { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .5rem; }
.jp-side-facts li { display: flex; align-items: center; gap: .55rem; font-size: .85rem; color: var(--text-primary); }
.jp-side-facts i { color: var(--primary); width: 16px; text-align: center; flex-shrink: 0; }

.jp-summary-list { margin: 0; display: flex; flex-direction: column; }
.jp-summary-list > div {
    display: flex; justify-content: space-between; gap: 1rem;
    padding: .55rem 0; border-bottom: 1px solid #F4F5FB; font-size: .85rem;
}
.jp-summary-list > div:last-child { border-bottom: none; }
.jp-summary-list dt { color: var(--text-secondary); flex-shrink: 0; }
.jp-summary-list dd { margin: 0; font-weight: 600; color: var(--text-primary); text-align: right; overflow-wrap: break-word; }

.jp-safety-card { border-color: #BBF7D0; background: #F0FDF4; }
.jp-safety-card .jp-side-title { color: #15803D; }

/* ── Sticky mobile apply ── */
.jp-sticky-apply-spacer { height: 70px; }
.jp-sticky-apply {
    position: fixed; bottom: 0; left: 0; right: 0; z-index: 1040;
    display: flex; align-items: center; gap: .6rem;
    background: #fff; border-top: 1px solid var(--border);
    padding: .6rem .9rem calc(.6rem + env(safe-area-inset-bottom));
    box-shadow: 0 -4px 18px rgba(17,17,61,.12);
}
.jp-sticky-apply-info { flex: 1; min-width: 0; }
.jp-apply-btn { scroll-margin-top: 90px; }

/* ── Responsive ── */
@media (max-width: 991.98px) {
    .jp-overview-top { flex-wrap: wrap; }
    .jp-actions { width: 100%; min-width: 0; flex-direction: row; align-items: center; }
    .jp-btn-apply { flex: 1; }
    .jp-action-row { flex: 1; }
    .jp-sidebar { position: static; }
}
@media (max-width: 575.98px) {
    .jp-page { padding: 1rem 0 2.5rem; }
    .jp-overview-card { padding: 1.1rem; }
    .jp-company-logo img, .jp-logo-fallback { width: 60px; height: 60px; }
    .jp-logo-fallback { font-size: 1.5rem; border-radius: 14px; }
    .jp-job-title { font-size: 1.35rem; }
    .jp-section-card { padding: 1.1rem; }
    .jp-emp-grid { grid-template-columns: 1fr 1fr; }
    .jp-sticky-apply-info .fw-bold { font-size: .82rem; max-width: 55vw; }
}
@media (min-width: 992px) {
    .jp-sticky-apply, .jp-sticky-apply-spacer { display: none !important; }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ── Share (Web Share API → clipboard fallback) ──
    document.querySelectorAll('.jp-share-btn').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            var data = { title: btn.dataset.title || document.title, url: btn.dataset.url };
            try {
                if (navigator.share) {
                    await navigator.share(data);
                    return;
                }
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(data.url);
                    var i = btn.querySelector('i');
                    if (i) { i.className = 'bi bi-check-lg'; setTimeout(function(){ i.className = 'bi bi-share'; }, 1600); }
                    if (window.App && App.toast) App.toast('Link copied to clipboard', 'success');
                    return;
                }
                window.prompt('Copy this link:', data.url);
            } catch (e) { /* user cancelled share */ }
        });
    });

    // ── Smooth scroll for Apply Now anchors ──
    document.querySelectorAll('a[href="#apply"]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var t = document.querySelector('#apply');
            if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        });
    });
});
</script>
@endpush
