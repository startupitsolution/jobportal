@extends('layouts.website')
@section('title', $page->meta_title ?: $page->title)
@section('meta_description', $page->meta_description ?: Str::limit(strip_tags($page->content), 155))

@section('content')
@php
    $relatedPages = \App\Models\Page::where('is_active', true)->where('id', '!=', $page->id)
        ->orderBy('title')->limit(4)->get();
@endphp
<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $page->title }}</li>
            </ol>
        </nav>
        <h1 class="page-hero-title">{{ $page->title }}</h1>
        @if($page->updated_at)
        <p class="page-hero-subtitle mb-0"><i class="bi bi-clock-history me-1"></i>Last updated {{ $page->updated_at->format('M d, Y') }}</p>
        @endif
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:860px">
        <article class="cms-content card"><div class="card-body p-4 p-lg-5">{!! $page->content !!}</div></article>

        @if($relatedPages->isNotEmpty())
        <div class="mt-5 pt-4 border-top">
            <h5 class="mb-3">Explore more</h5>
            <div class="d-flex flex-wrap gap-2">
                @foreach($relatedPages as $p)
                <a href="{{ route('page.show', $p->slug) }}" class="city-chip"><i class="bi bi-file-earmark-text"></i>{{ $p->title }}</a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</section>
@endsection
