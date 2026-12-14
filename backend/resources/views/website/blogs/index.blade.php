@extends('layouts.website')
@section('title', 'Career Blog & Insights')
@section('meta_description', 'Career tips, industry trends, resume advice and job-search guides — insights to help your career grow.')

@php
    $readMins = fn($b) => max(1, (int) ceil(str_word_count(strip_tags((string) $b->content)) / 200));
@endphp

@section('content')
<section class="page-hero">
    <div class="container text-center">
        <span class="hero-eyebrow">Career Blog</span>
        <h1 class="page-hero-title">Career Insights & Guides</h1>
        <p class="page-hero-subtitle mx-auto">Tips, industry trends and expert advice to help your career grow</p>
        <div class="hero-search blog-search">
            <form method="GET" action="{{ route('blogs.index') }}" class="d-flex gap-2 justify-content-center flex-wrap" role="search">
                <label for="blogSearch" class="visually-hidden">Search articles</label>
                <input type="text" name="q" id="blogSearch" value="{{ request('q') }}" class="form-control" placeholder="Search articles…" style="max-width:340px">
                <button class="btn btn-light"><i class="bi bi-search"></i> Search</button>
            </form>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        @if($categories->count())
        <nav aria-label="Article categories" class="d-flex flex-wrap gap-2 justify-content-center mb-4">
            <a href="{{ route('blogs.index') }}" class="city-chip {{ !request('category') ? 'active' : '' }}"><i class="bi bi-grid"></i>All</a>
            @foreach($categories as $cat)
            <a href="{{ route('blogs.index', ['category' => $cat]) }}" class="city-chip {{ request('category') === $cat ? 'active' : '' }}">{{ $cat }}</a>
            @endforeach
        </nav>
        @endif

        @if(request('q') || request('category'))
        <p class="text-center text-muted small mb-4">
            Showing results{{ request('q') ? ' for “' . request('q') . '”' : '' }}{{ request('category') ? ' in ' . request('category') : '' }}
            — <a href="{{ route('blogs.index') }}">clear filters</a>
        </p>
        @endif

        @if($featured)
        <a href="{{ route('blogs.show', $featured) }}" class="featured-blog card mb-5 text-decoration-none">
            <div class="row g-0 align-items-stretch">
                <div class="col-md-5 featured-blog-media">
                    @php $art = \App\Support\CardArt::for($featured->category ?? $featured->title); @endphp
                    <div class="featured-blog-cover" style="background: {{ $art['gradient'] }}">
                        @if($featured->cover_image)
                            <img src="{{ asset('storage/'.$featured->cover_image) }}" alt="{{ $featured->title }}" loading="lazy">
                        @else
                            <i class="bi {{ $art['icon'] }}"></i>
                        @endif
                        <span class="featured-blog-badge"><i class="bi bi-star-fill"></i> Featured</span>
                    </div>
                </div>
                <div class="col-md-7 d-flex flex-column justify-content-center p-4 p-lg-5">
                    <span class="blog-category mb-2">{{ $featured->category ?? 'Career' }}</span>
                    <h3 class="fw-bold mb-2">{{ $featured->title }}</h3>
                    <p class="text-muted mb-3">{{ Str::limit($featured->excerpt, 180) }}</p>
                    <div class="text-muted small d-flex flex-wrap gap-3">
                        <span><i class="bi bi-calendar3"></i> {{ $featured->published_at?->format('M d, Y') }}</span>
                        <span><i class="bi bi-clock"></i> {{ $readMins($featured) }} min read</span>
                        @if($featured->author)<span><i class="bi bi-person"></i> {{ $featured->author->name }}</span>@endif
                        <span><i class="bi bi-eye"></i> {{ number_format($featured->views_count ?? 0) }} views</span>
                    </div>
                    <span class="btn btn-primary mt-3 align-self-start">Read article <i class="bi bi-arrow-right"></i></span>
                </div>
            </div>
        </a>
        @endif

        @if($blogs->count())
        <div class="row g-4">
            @foreach($blogs as $blog)
            <div class="col-md-6 col-lg-4 d-flex">
                <a href="{{ route('blogs.show', $blog) }}" class="blog-card h-100 w-100">
                    @if($blog->cover_image)<img src="{{ asset('storage/'.$blog->cover_image) }}" class="blog-cover" alt="{{ $blog->title }}" loading="lazy">
                    @else@php $art = \App\Support\CardArt::for($blog->category ?? $blog->title); @endphp<div class="blog-cover blog-cover-art" style="background: {{ $art['gradient'] }}"><i class="bi {{ $art['icon'] }}"></i></div>@endif
                    <div class="blog-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="blog-category">{{ $blog->category ?? 'Career' }}</span>
                            <span class="text-muted xsmall"><i class="bi bi-clock"></i> {{ $readMins($blog) }} min</span>
                        </div>
                        <h5 class="blog-title">{{ $blog->title }}</h5>
                        <p class="blog-excerpt">{{ Str::limit($blog->excerpt ?: strip_tags($blog->content), 110) }}</p>
                        <div class="blog-meta mt-auto d-flex justify-content-between align-items-center">
                            <span>
                                <i class="bi bi-calendar3"></i> {{ $blog->published_at?->format('M d, Y') }}
                                @if($blog->author) · {{ Str::limit($blog->author->name, 18) }}@endif
                            </span>
                            <span class="blog-read">Read <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        <div class="mt-5 d-flex justify-content-center">{{ $blogs->links() }}</div>
        @else
        <div class="empty-state">
            <i class="bi bi-journal-text display-4 text-muted"></i>
            <h5 class="mt-3">No articles found</h5>
            <p class="text-muted">{{ request('q') || request('category') ? 'Try a different search or browse all articles.' : "We're writing fresh career content — check back soon." }}</p>
            <div class="d-flex gap-2 justify-content-center">
                @if(request('q') || request('category'))
                    <a href="{{ route('blogs.index') }}" class="btn btn-primary">Browse all articles</a>
                @endif
                <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary">Browse jobs instead</a>
            </div>
        </div>
        @endif
    </div>
</section>
@endsection
