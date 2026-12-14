@extends('layouts.website')
@section('title', 'Career Resources')
@section('meta_description', 'Guides, handbooks and playbooks to accelerate your career — curated by industry experts.')
@section('content')
<section class="page-hero">
    <div class="container text-center">
        <span class="hero-eyebrow">Learn & Grow</span>
        <h1 class="page-hero-title">Career Resources</h1>
        <p class="page-hero-subtitle mx-auto">Guides, handbooks and playbooks to accelerate your career — curated by industry experts</p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:1100px">
        @forelse($resources as $category => $items)
        @php $art = \App\Support\CardArt::for($category); @endphp
        <div class="resource-category mb-5">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="category-art" style="background: {{ $art['gradient'] }};width:46px;height:46px;font-size:1.2rem;margin:0"><i class="bi {{ $art['icon'] }}"></i></span>
                <div>
                    <h2 class="h4 mb-0 fw-bold">{{ Str::headline($category) }}</h2>
                    <div class="text-muted small">{{ $items->count() }} {{ Str::plural('guide', $items->count()) }}</div>
                </div>
            </div>
            <div class="row g-3">
                @foreach($items as $res)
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
                @endforeach
            </div>
        </div>
        @empty
        <div class="empty-state">
            <i class="bi bi-journal-bookmark display-4 text-muted"></i>
            <h5 class="mt-3">Resources coming soon</h5>
            <p class="text-muted">We're preparing in-depth career guides — in the meantime, check out our articles and salary benchmarks.</p>
            <div class="d-flex gap-2 justify-content-center flex-wrap mt-2">
                <a href="{{ route('blogs.index') }}" class="btn btn-primary">Read the blog</a>
                <a href="{{ route('salary-guide') }}" class="btn btn-outline-primary">Salary Guide</a>
                <a href="{{ route('interview-prep') }}" class="btn btn-outline-primary">Interview Prep</a>
                <a href="{{ route('contact') }}" class="btn btn-outline-secondary">Suggest a topic</a>
            </div>
        </div>
        @endforelse
    </div>
</section>
@endsection
