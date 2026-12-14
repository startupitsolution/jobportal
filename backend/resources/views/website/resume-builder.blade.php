@extends('layouts.website')
@section('title', 'Free Resume Builder')
@section('meta_description', 'Build a professional, ATS-friendly resume in minutes. Choose from ' . ($templateCount ?? 0) . '+ templates, fill in your details and download a polished PDF — free.')

@php
    $me = auth()->user();
    $isCandidate = $me?->isCandidate();
    $builderUrl = $isCandidate ? route('candidate.resume-builder.index') : route('register', ['role' => 'candidate']);
    $createUrl = fn($t) => $isCandidate ? route('candidate.resume-builder.create', $t) : route('register', ['role' => 'candidate']);
@endphp

@section('content')
{{-- ═══ HERO ═══ --}}
<section class="page-hero text-center">
    <div class="container">
        <span class="hero-eyebrow">Resume Builder</span>
        <h1 class="page-hero-title">Build a resume that gets you hired</h1>
        <p class="page-hero-subtitle mx-auto">Professional templates, guided sections and one-click PDF downloads — free for every candidate.</p>
        <div class="mt-4 d-flex gap-2 justify-content-center flex-wrap">
            <a href="{{ $builderUrl }}" class="btn btn-primary btn-lg"><i class="bi bi-magic me-1"></i>{{ $isCandidate ? 'Open Resume Builder' : 'Start Building Free' }}</a>
            <a href="#templates" class="btn btn-outline-primary btn-lg"><i class="bi bi-grid-3x3-gap me-1"></i>Browse templates</a>
        </div>
        <div class="row g-3 mt-4 hero-stats justify-content-center">
            <div class="col-6 col-md-3 stat"><div class="kpi-card h-100"><div class="kpi-icon kpi-purple"><i class="bi bi-layout-text-window"></i></div><div><div class="kpi-value">{{ $templateCount ?? 0 }}+</div><div class="kpi-label">Templates</div></div></div></div>
            <div class="col-6 col-md-3 stat"><div class="kpi-card h-100"><div class="kpi-icon kpi-blue"><i class="bi bi-filetype-pdf"></i></div><div><div class="kpi-value">PDF</div><div class="kpi-label">Instant export</div></div></div></div>
            <div class="col-6 col-md-3 stat"><div class="kpi-card h-100"><div class="kpi-icon kpi-teal"><i class="bi bi-robot"></i></div><div><div class="kpi-value">ATS</div><div class="kpi-label">Optimized</div></div></div></div>
            <div class="col-6 col-md-3 stat"><div class="kpi-card h-100"><div class="kpi-icon kpi-green"><i class="bi bi-cash"></i></div><div><div class="kpi-value">Free</div><div class="kpi-label">Core builder</div></div></div></div>
        </div>
        @if($me && !$me->isCandidate())
        <p class="text-muted small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>The resume builder is available on candidate accounts.</p>
        @endif
    </div>
</section>

{{-- ═══ FEATURES ═══ --}}
<section class="section">
    <div class="container">
        <div class="section-header justify-content-center text-center">
            <div>
                <h2 class="section-title">Everything you need in one place</h2>
                <p class="section-subtitle">From blank page to interview-ready resume</p>
            </div>
        </div>
        <div class="row g-4">
            @php
            $features = [
                ['icon' => 'bi-grid-3x3-gap', 'title' => 'Designer templates', 'desc' => 'Pick from ' . ($templateCount ?? 0) . '+ hand-crafted layouts for every industry and experience level.'],
                ['icon' => 'bi-person-lines-fill', 'title' => 'Pre-filled from profile', 'desc' => 'Your education, experience and skills carry over automatically — edit anything in seconds.'],
                ['icon' => 'bi-search', 'title' => 'ATS-friendly output', 'desc' => 'Clean formatting that applicant tracking systems can actually parse.'],
                ['icon' => 'bi-file-earmark-arrow-down', 'title' => 'One-click PDF', 'desc' => 'Download a print-ready PDF instantly — share it anywhere.'],
                ['icon' => 'bi-arrow-repeat', 'title' => 'Multiple versions', 'desc' => 'Tailor a different resume for each role and switch between them anytime.'],
                ['icon' => 'bi-shield-check', 'title' => 'Private by default', 'desc' => 'Your resume data stays yours — control visibility from your privacy settings.'],
            ];
            @endphp
            @foreach($features as $f)
            <div class="col-md-6 col-lg-4">
                <div class="kpi-card h-100">
                    <div class="kpi-icon kpi-purple"><i class="bi {{ $f['icon'] }}"></i></div>
                    <div>
                        <div class="fw-bold">{{ $f['title'] }}</div>
                        <div class="text-muted small">{{ $f['desc'] }}</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══ TEMPLATE GALLERY ═══ --}}
@if($templates->isNotEmpty())
<section class="section section-alt" id="templates">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Choose your template</h2>
                <p class="section-subtitle">{{ $templateCount }} professional designs — preview and start building</p>
            </div>
            <a href="{{ route('candidate.resume-builder.templates') }}" class="btn btn-outline-primary btn-sm d-none d-md-inline-block">All templates <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @foreach($templates as $t)
            <div class="col-md-6 col-lg-4">
                <div class="template-card h-100">
                    @if($t->preview_image)
                        <img src="{{ asset('storage/'.$t->preview_image) }}" class="template-thumb" alt="{{ $t->name }} preview" loading="lazy">
                    @else
                    @php $mockGrad = \App\Support\CardArt::bg($t->name); @endphp
                    <div class="template-thumb resume-mock" style="--mock-grad: {{ $mockGrad }}">
                        <div class="rm-doc">
                            <div class="rm-bar"></div>
                            <div class="rm-name"></div>
                            <div class="rm-line w70"></div>
                            <div class="rm-gap"></div>
                            <div class="rm-sec"></div>
                            <div class="rm-line"></div>
                            <div class="rm-line w80"></div>
                            <div class="rm-line w60"></div>
                            <div class="rm-gap"></div>
                            <div class="rm-sec"></div>
                            <div class="rm-line w90"></div>
                            <div class="rm-line w70"></div>
                        </div>
                    </div>
                    @endif
                    <div class="template-body d-flex flex-column">
                        <h6 class="mb-1">{{ $t->name }}</h6>
                        @if($t->description)<p class="text-muted small mb-2">{{ Str::limit($t->description, 90) }}</p>@endif
                        <div class="d-flex gap-1 mb-3 flex-wrap">
                            @if($t->is_ats_friendly)<span class="badge bg-success-subtle text-success">ATS Friendly</span>@endif
                            @if($t->is_premium)<span class="badge bg-warning-subtle text-warning-emphasis">Premium</span>@endif
                            @if($t->category)<span class="badge bg-light text-dark border">{{ Str::headline($t->category) }}</span>@endif
                        </div>
                        <a href="{{ $createUrl($t) }}" class="btn btn-outline-primary btn-sm mt-auto">
                            <i class="bi bi-magic me-1"></i>{{ $isCandidate ? 'Use this template' : 'Sign up to use' }}
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a href="{{ $builderUrl }}" class="btn btn-primary">{{ $isCandidate ? 'Open Resume Builder' : 'Create free account' }}</a>
        </div>
    </div>
</section>
@endif

{{-- ═══ HOW IT WORKS ═══ --}}
<section class="section">
    <div class="container text-center" style="max-width:900px">
        <h2 class="section-title">How it works</h2>
        <p class="section-subtitle">From sign-up to downloaded resume in under 10 minutes</p>
        <div class="row mt-4 g-4">
            <div class="col-md-4"><div class="how-step"><div class="how-num">1</div><h6>Pick a template</h6><p class="text-muted small">Choose from ATS-friendly professional designs</p></div></div>
            <div class="col-md-4"><div class="how-step"><div class="how-num">2</div><h6>Fill in details</h6><p class="text-muted small">Pre-filled from your profile or start fresh</p></div></div>
            <div class="col-md-4"><div class="how-step"><div class="how-num">3</div><h6>Download PDF</h6><p class="text-muted small">Export instantly and start applying</p></div></div>
        </div>
    </div>
</section>

{{-- ═══ BOTTOM CTA ═══ --}}
<section class="section section-alt">
    <div class="container">
        <div class="gradient-card text-center">
            <h3>Your next job starts with a great resume</h3>
            <p class="mb-4" style="opacity:.9">Join thousands of candidates who built their resume here — it's free to start.</p>
            <a href="{{ $builderUrl }}" class="btn btn-light btn-lg"><i class="bi bi-magic me-1"></i>{{ $isCandidate ? 'Continue building' : 'Start Building Free' }}</a>
        </div>
    </div>
</section>
@endsection
