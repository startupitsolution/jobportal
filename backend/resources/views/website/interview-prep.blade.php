@extends('layouts.website')
@section('title', 'Interview Preparation')
@section('meta_description', 'Ace your next interview — question banks, role-specific guides, tips and mock practice resources.')
@section('content')
<section class="page-hero">
    <div class="container text-center">
        <span class="hero-eyebrow">Get Interview-Ready</span>
        <h1 class="page-hero-title">Interview Preparation</h1>
        <p class="page-hero-subtitle mx-auto">Ace your next interview — question banks, tips and mock practice guides</p>
    </div>
</section>

<section class="section">
    <div class="container">
        {{-- Process strip --}}
        <div class="row g-3 mb-5 justify-content-center">
            @php
            $steps = [
                ['icon' => 'bi-journal-text',     'title' => 'Study the guide',   'desc' => 'Role-specific questions & answers'],
                ['icon' => 'bi-mic',              'title' => 'Practice aloud',   'desc' => 'Rehearse STAR-format answers'],
                ['icon' => 'bi-people',           'title' => 'Mock interview',   'desc' => 'Simulate with a friend or mentor'],
                ['icon' => 'bi-trophy',           'title' => 'Ace the interview','desc' => 'Walk in confident & prepared'],
            ];
            @endphp
            @foreach($steps as $i => $s)
            <div class="col-6 col-md-3">
                <div class="interview-step text-center">
                    <span class="interview-step-icon"><i class="bi {{ $s['icon'] }}"></i></span>
                    <div class="fw-bold small mt-2">{{ $i+1 }}. {{ $s['title'] }}</div>
                    <div class="text-muted" style="font-size:.75rem">{{ $s['desc'] }}</div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="container" style="max-width:1100px">
            @php $prepArt = \App\Support\CardArt::for('interview preparation'); @endphp
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="category-art" style="background: {{ $prepArt['gradient'] }}"><i class="bi {{ $prepArt['icon'] }}"></i></span>
                <div>
                    <h2 class="h4 mb-0 fw-bold">Interview Guides</h2>
                    <div class="text-muted small">{{ $resources->count() }} {{ Str::plural('guide', $resources->count()) }} · Technical, HR & managerial rounds</div>
                </div>
            </div>

            <div class="row g-3">
                @forelse($resources as $res)
                <div class="col-md-6">
                    <div class="resource-card h-100">
                        <div class="d-flex gap-3">
                            @if($res->featured_image)
                                <img src="{{ asset('storage/'.$res->featured_image) }}" alt="{{ $res->title }}" class="rounded" loading="lazy" style="width:64px;height:64px;object-fit:cover;flex-shrink:0">
                            @else
                                <span class="resource-icon" style="background: {{ \App\Support\CardArt::bg($res->title) }}"><i class="bi {{ \App\Support\CardArt::icon($res->title) }}"></i></span>
                            @endif
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    <h6 class="fw-bold mb-0">{{ $res->title }}</h6>
                                    @if($res->type)<span class="badge bg-light text-dark border xsmall">{{ Str::headline($res->type) }}</span>@endif
                                </div>
                                @if($res->excerpt)<p class="text-muted small mb-2">{{ Str::limit($res->excerpt, 110) }}</p>
                                @else<p class="text-muted small mb-2">{{ Str::limit(strip_tags($res->content), 110) }}</p>@endif
                                <details class="resource-details">
                                    <summary class="resource-read">Read guide <i class="bi bi-chevron-down"></i></summary>
                                    <div class="resource-full mt-3">{!! $res->content !!}</div>
                                </details>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12">
                    <div class="empty-state">
                        <i class="bi bi-people display-4 text-muted"></i>
                        <h5 class="mt-3">Interview guides coming soon</h5>
                        <p class="text-muted">Question banks and mock interview guides are on the way — meanwhile, our blog has interview tips.</p>
                        <div class="d-flex gap-2 justify-content-center flex-wrap">
                            <a href="{{ route('blogs.index', ['category' => 'interview']) }}" class="btn btn-primary">Interview articles</a>
                            <a href="{{ route('salary-guide') }}" class="btn btn-outline-primary">Salary Guide</a>
                            <a href="{{ route('contact') }}" class="btn btn-outline-secondary">Suggest a topic</a>
                        </div>
                    </div>
                </div>
                @endforelse
            </div>

            @if($blogs->count())
            <h3 class="h5 fw-bold mt-5 mb-3">Related articles</h3>
            <div class="row g-3">
                @foreach($blogs as $b)
                <div class="col-md-4 d-flex">
                    <a href="{{ route('blogs.show', $b) }}" class="blog-card h-100 w-100">
                        @if($b->cover_image)<img src="{{ asset('storage/'.$b->cover_image) }}" class="blog-cover" alt="{{ $b->title }}" loading="lazy">
                        @else@php $art = \App\Support\CardArt::for($b->category ?? $b->title); @endphp<div class="blog-cover blog-cover-art" style="background: {{ $art['gradient'] }}"><i class="bi {{ $art['icon'] }}"></i></div>@endif
                        <div class="blog-body"><span class="blog-category">{{ $b->category ?? 'Career' }}</span><h6 class="blog-title">{{ $b->title }}</h6><div class="blog-meta">{{ $b->published_at?->format('M d, Y') }}</div></div>
                    </a>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</section>
@endsection
