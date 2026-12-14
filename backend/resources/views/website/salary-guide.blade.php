@extends('layouts.website')
@section('title', 'Salary Guide')
@section('meta_description', 'Salary benchmarks by role, experience and city — negotiate your offer with confidence.')
@section('content')
<section class="page-hero">
    <div class="container text-center">
        <span class="hero-eyebrow">Know Your Worth</span>
        <h1 class="page-hero-title">Salary Guide</h1>
        <p class="page-hero-subtitle mx-auto">Salary benchmarks by role, experience and city — negotiate with confidence</p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:1100px">
        @php $salaryArt = \App\Support\CardArt::for('salary finance money'); @endphp
        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="category-art" style="background: {{ $salaryArt['gradient'] }}"><i class="bi {{ $salaryArt['icon'] }}"></i></span>
            <div>
                <h2 class="h4 mb-0 fw-bold">Salary Benchmarks</h2>
                <div class="text-muted small">{{ $resources->count() }} {{ Str::plural('guide', $resources->count()) }} · Updated regularly</div>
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
                            <span class="resource-icon" style="background: {{ \App\Support\CardArt::bg($res->title) }}"><i class="bi bi-cash-stack"></i></span>
                        @endif
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <h6 class="fw-bold mb-0">{{ $res->title }}</h6>
                                @if($res->type)<span class="badge bg-light text-dark border xsmall">{{ Str::headline($res->type) }}</span>@endif
                            </div>
                            @if($res->excerpt)<p class="text-muted small mb-2">{{ Str::limit($res->excerpt, 110) }}</p>@endif
                            <details class="resource-details">
                                <summary class="resource-read">View salary data <i class="bi bi-chevron-down"></i></summary>
                                <div class="resource-full mt-3">{!! $res->content !!}</div>
                            </details>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="empty-state">
                    <i class="bi bi-cash-coin display-4 text-muted"></i>
                    <h5 class="mt-3">Salary guides coming soon</h5>
                    <p class="text-muted">We're compiling benchmarks for top roles and cities — meanwhile, browse open roles to see advertised salaries.</p>
                    <div class="d-flex gap-2 justify-content-center flex-wrap">
                        <a href="{{ route('jobs.index') }}" class="btn btn-primary">Explore open roles</a>
                        <a href="{{ route('blogs.index') }}" class="btn btn-outline-primary">Career articles</a>
                        <a href="{{ route('contact') }}" class="btn btn-outline-secondary">Request a benchmark</a>
                    </div>
                </div>
            </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
