@extends('layouts.website')
@section('title', $blog->title)
@section('meta_description', $blog->excerpt ?: Str::limit(strip_tags($blog->content), 155))

@section('meta')
@php
    $readMins = max(1, (int) ceil(str_word_count(strip_tags((string) $blog->content)) / 200));
    $shareUrl = route('blogs.show', $blog);
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $blog->title,
        'description' => $blog->excerpt ?: Str::limit(strip_tags($blog->content), 200),
        'datePublished' => optional($blog->published_at)->toIso8601String(),
        'dateModified' => optional($blog->updated_at)->toIso8601String(),
        'author' => ['@type' => 'Person', 'name' => $blog->author?->name ?? config('app.name')],
        'publisher' => ['@type' => 'Organization', 'name' => config('app.name')],
        'mainEntityOfPage' => $shareUrl,
        'image' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
    ];
    $jsonLd = array_filter($jsonLd, fn($v) => $v !== null);
@endphp
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
<section class="section pt-4">
    <div class="container" style="max-width:860px">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('blogs.index') }}">Blog</a></li>
                @if($blog->category)
                <li class="breadcrumb-item"><a href="{{ route('blogs.index', ['category' => $blog->category]) }}">{{ $blog->category }}</a></li>
                @endif
                <li class="breadcrumb-item active" aria-current="page">{{ Str::limit($blog->title, 40) }}</li>
            </ol>
        </nav>

        {{-- ═══ HERO ═══ --}}
        <header class="mb-4">
            <span class="blog-category mb-2 d-inline-block">{{ $blog->category ?? 'Career' }}</span>
            <h1 class="blog-page-title">{{ $blog->title }}</h1>
            <div class="text-muted d-flex flex-wrap gap-3 align-items-center mt-3">
                @if($blog->author)
                <span class="d-flex align-items-center gap-2">
                    @if($blog->author->avatar)<img src="{{ asset('storage/'.$blog->author->avatar) }}" alt="" class="rounded-circle" width="28" height="28" style="object-fit:cover">
                    @else<span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold" style="width:28px;height:28px;background:var(--gradient);font-size:.75rem">{{ strtoupper(substr($blog->author->name,0,1)) }}</span>@endif
                    <span class="fw-semibold text-dark">{{ $blog->author->name }}</span>
                </span>
                @endif
                <span><i class="bi bi-calendar3"></i> {{ $blog->published_at?->format('F d, Y') }}</span>
                <span><i class="bi bi-clock"></i> {{ $readMins }} min read</span>
                <span><i class="bi bi-eye"></i> {{ number_format($blog->views_count ?? 0) }} views</span>
            </div>
        </header>

        @if($blog->cover_image)
        <figure class="mb-4">
            <img src="{{ asset('storage/'.$blog->cover_image) }}" class="img-fluid rounded shadow-sm w-100" alt="{{ $blog->title }}" loading="eager">
        </figure>
        @else
        @php $art = \App\Support\CardArt::for($blog->category ?? $blog->title); @endphp
        <div class="blog-cover blog-cover-art rounded mb-4 d-flex align-items-center justify-content-center" style="background: {{ $art['gradient'] }};height:280px">
            <i class="bi {{ $art['icon'] }}" style="font-size:4rem;color:rgba(255,255,255,.9)"></i>
        </div>
        @endif

        {{-- ═══ CONTENT ═══ --}}
        <article class="blog-content">
            {!! $blog->content !!}
        </article>

        {{-- ═══ SHARE + CTA ═══ --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-5 pt-4 border-top">
            <div>
                <div class="text-muted small mb-2">Share this article</div>
                <div class="d-flex gap-2">
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-icon" aria-label="Share on Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}&text={{ urlencode($blog->title) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-icon" aria-label="Share on X"><i class="bi bi-twitter-x"></i></a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($shareUrl) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-icon" aria-label="Share on LinkedIn"><i class="bi bi-linkedin"></i></a>
                    <a href="https://wa.me/?text={{ urlencode($blog->title . ' ' . $shareUrl) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-icon" aria-label="Share on WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <button type="button" class="btn btn-outline-primary btn-icon" id="copyLinkBtn" aria-label="Copy link"><i class="bi bi-link-45deg"></i></button>
                </div>
            </div>
            <a href="{{ route('jobs.index') }}" class="btn btn-primary"><i class="bi bi-briefcase me-1"></i>Browse open jobs</a>
        </div>

        {{-- ═══ RELATED ═══ --}}
        @if($related->count())
        <hr class="my-5">
        <h4 class="mb-4">Related articles</h4>
        <div class="row g-4">
            @foreach($related as $r)
            <div class="col-md-4 d-flex">
                <a href="{{ route('blogs.show', $r) }}" class="blog-card h-100 w-100">
                    @if($r->cover_image)<img src="{{ asset('storage/'.$r->cover_image) }}" class="blog-cover" alt="{{ $r->title }}" loading="lazy">
                    @else@php $rArt = \App\Support\CardArt::for($r->category ?? $r->title); @endphp<div class="blog-cover blog-cover-art" style="background: {{ $rArt['gradient'] }}"><i class="bi {{ $rArt['icon'] }}"></i></div>@endif
                    <div class="blog-body">
                        <span class="blog-category">{{ $r->category ?? 'Career' }}</span>
                        <h6 class="blog-title">{{ $r->title }}</h6>
                        <div class="blog-meta">{{ $r->published_at?->format('M d, Y') }}</div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
document.getElementById('copyLinkBtn')?.addEventListener('click', async function () {
    const btn = this;
    const url = @json($shareUrl);
    try {
        await navigator.clipboard.writeText(url);
        const icon = btn.querySelector('i');
        icon.className = 'bi bi-check-lg';
        setTimeout(() => { icon.className = 'bi bi-link-45deg'; }, 1500);
    } catch (e) {
        window.prompt('Copy this link:', url);
    }
});
</script>
@endpush
