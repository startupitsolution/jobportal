@extends('layouts.website')
@section('title', $company->name . ' — Company Profile')
@section('meta_description', \Illuminate\Support\Str::limit($company->description ?? $company->name . ' is hiring on ' . config('app.name'), 155))

@php
    $verified = $company->verification_status === 'verified';
    $yearsInBusiness = $company->established_year ? max(0, (int) date('Y') - (int) $company->established_year) : null;
    $domain = $company->website ? parse_url(str_starts_with($company->website, 'http') ? $company->website : 'https://' . $company->website, PHP_URL_HOST) : null;
    $initials = collect(explode(' ', trim($company->name)))->filter()->take(2)->map(fn($w) => strtoupper($w[0]))->implode('');
    $hasCulture = filled($company->culture);
    $hasBenefits = count($benefits ?? []) > 0;
    $hasGallery = $company->gallery->count() > 0;
    $hasReviews = $rating['cnt'] > 0;
    $tabs = [
        'overview' => 'Overview',
        'jobs'     => 'Jobs' . ($totalJobs ? ' (' . $totalJobs . ')' : ''),
        'reviews'  => 'Reviews' . ($rating['cnt'] ? ' (' . $rating['cnt'] . ')' : ''),
    ];
    if ($hasGallery) $tabs['gallery'] = 'Gallery (' . $company->gallery->count() . ')';
    if ($hasCulture) $tabs['culture'] = 'Culture';
    if ($hasBenefits) $tabs['benefits'] = 'Benefits';
@endphp

@section('content')
{{-- ═══════════ COMPANY HERO ═══════════ --}}
<section class="cp-hero">
    <div class="cp-cover" style="background: {{ \App\Support\CardArt::bg($company->industry?->name ?? $company->name) }}">
        @if($company->cover_image)
            <img src="{{ asset('storage/'.$company->cover_image) }}" alt="{{ $company->name }} cover">
        @endif
    </div>
    <div class="container cp-hero-inner">
        <div class="cp-profile-card">
            <div class="cp-logo-wrap">
                @if($company->logo)
                    <img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }} logo" class="cp-logo">
                @else
                    <div class="cp-logo cp-logo-fallback" style="background: {{ \App\Support\CardArt::bg($company->name) }}">{{ $initials ?: 'C' }}</div>
                @endif
            </div>
            <div class="cp-identity">
                <h1 class="cp-name">
                    {{ $company->name }}
                    @if($verified)<i class="bi bi-patch-check-fill cp-verified-badge" title="Verified company"></i>@endif
                    @if($company->is_featured)<span class="cp-badge cp-badge-featured ms-1">Featured</span>@endif
                </h1>
                <div class="cp-meta">
                    @if($company->industry?->name)<span><i class="bi bi-diagram-3"></i>{{ $company->industry->name }}</span>@endif
                    @if($company->headquarters)<span><i class="bi bi-geo-alt"></i>{{ $company->headquarters }}</span>@endif
                    @if($company->company_size)<span><i class="bi bi-people"></i>{{ $company->company_size }} employees</span>@endif
                    @if($company->established_year)<span><i class="bi bi-calendar3"></i>Est. {{ $company->established_year }}</span>@endif
                </div>
                <div class="cp-submeta">
                    @if($hasReviews)
                    <span class="cp-rating"><i class="bi bi-star-fill"></i>{{ number_format($rating['avg'], 1) }} <small>({{ $rating['cnt'] }} review{{ $rating['cnt'] !== 1 ? 's' : '' }})</small></span>
                    @endif
                    <span><i class="bi bi-person-plus"></i>{{ number_format($company->followers_count) }} followers</span>
                    <span><i class="bi bi-briefcase"></i>{{ $totalJobs }} open position{{ $totalJobs !== 1 ? 's' : '' }}</span>
                </div>
            </div>
            <div class="cp-actions">
                @auth
                <button class="btn {{ $isFollowing ? 'btn-primary' : 'btn-outline-primary' }} follow-btn"
                        data-url="{{ route('companies.follow', $company) }}"
                        data-following="{{ $isFollowing ? 'true' : 'false' }}">
                    <i class="bi {{ $isFollowing ? 'bi-check-lg' : 'bi-plus-lg' }}"></i> {{ $isFollowing ? 'Following' : 'Follow' }}
                </button>
                @else
                <a href="{{ route('login') }}" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Follow</a>
                @endauth
                <button class="btn btn-outline-secondary cp-share-btn" data-url="{{ route('companies.show', $company) }}" data-name="{{ $company->name }}">
                    <i class="bi bi-share"></i><span class="d-none d-sm-inline ms-1">Share</span>
                </button>
                @if($company->website)
                <a href="{{ $company->website }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary">
                    <i class="bi bi-globe"></i><span class="d-none d-sm-inline ms-1">Visit Website</span>
                </a>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ═══════════ TAB NAV ═══════════ --}}
<nav class="cp-tabs-bar">
    <div class="container">
        <ul class="cp-tabs">
            @foreach($tabs as $key => $label)
            <li><a href="#cp-{{ $key }}" class="cp-tab {{ $loop->first ? 'active' : '' }}">{{ $label }}</a></li>
            @endforeach
        </ul>
    </div>
</nav>

<section class="section cp-body">
    <div class="container">
        <div class="row g-4">
            {{-- ═══════ MAIN COLUMN ═══════ --}}
            <div class="col-lg-8">

                {{-- ── OVERVIEW ── --}}
                <div id="cp-overview" class="cp-section">
                    @if($company->description)
                    <div class="cp-card">
                        <h2 class="cp-card-title">About {{ $company->name }}</h2>
                        <div class="cp-about-text" id="aboutText">
                            {!! nl2br(e($company->description)) !!}
                        </div>
                        <button class="cp-readmore" id="aboutToggle" style="display:none">Read more</button>
                    </div>
                    @endif

                    {{-- Stats --}}
                    <div class="row g-3 cp-stats">
                        <div class="col-6 col-md-4">
                            <div class="cp-stat"><div class="cp-stat-icon cp-stat-purple"><i class="bi bi-briefcase"></i></div>
                                <div><div class="cp-stat-value">{{ $totalJobs }}</div><div class="cp-stat-label">Active Jobs</div></div></div>
                        </div>
                        @if($company->company_size)
                        <div class="col-6 col-md-4">
                            <div class="cp-stat"><div class="cp-stat-icon cp-stat-blue"><i class="bi bi-people"></i></div>
                                <div><div class="cp-stat-value">{{ $company->company_size }}</div><div class="cp-stat-label">Team Size</div></div></div>
                        </div>
                        @endif
                        <div class="col-6 col-md-4">
                            <div class="cp-stat"><div class="cp-stat-icon cp-stat-teal"><i class="bi bi-person-plus"></i></div>
                                <div><div class="cp-stat-value">{{ number_format($company->followers_count) }}</div><div class="cp-stat-label">Followers</div></div></div>
                        </div>
                        @if($hasReviews)
                        <div class="col-6 col-md-4">
                            <div class="cp-stat"><div class="cp-stat-icon cp-stat-amber"><i class="bi bi-star-fill"></i></div>
                                <div><div class="cp-stat-value">{{ number_format($rating['avg'], 1) }}</div><div class="cp-stat-label">Rating ({{ $rating['cnt'] }})</div></div></div>
                        </div>
                        @endif
                        @if($yearsInBusiness)
                        <div class="col-6 col-md-4">
                            <div class="cp-stat"><div class="cp-stat-icon cp-stat-green"><i class="bi bi-award"></i></div>
                                <div><div class="cp-stat-value">{{ $yearsInBusiness }}+</div><div class="cp-stat-label">Years in Business</div></div></div>
                        </div>
                        @endif
                    </div>

                    {{-- Culture --}}
                    @if($hasCulture)
                    <div id="cp-culture" class="cp-card cp-anchor">
                        <h2 class="cp-card-title">Life at {{ $company->name }}</h2>
                        <div class="cp-about-text">{!! nl2br(e($company->culture)) !!}</div>
                    </div>
                    @endif

                    {{-- Benefits --}}
                    @if($hasBenefits)
                    <div id="cp-benefits" class="cp-card cp-anchor">
                        <h2 class="cp-card-title">Benefits & Perks</h2>
                        <div class="cp-benefits-grid">
                            @foreach($benefits as $benefit)
                            <span class="benefit-chip">{{ is_array($benefit) ? ($benefit['name'] ?? json_encode($benefit)) : $benefit }}</span>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>

                {{-- ── JOBS ── --}}
                <div id="cp-jobs" class="cp-section cp-anchor">
                    <div class="cp-card">
                        <div class="cp-card-head">
                            <h2 class="cp-card-title mb-0">Open Positions <span class="cp-count">{{ $activeJobs->total() }}</span></h2>
                        </div>

                        {{-- Search + filters --}}
                        <form method="GET" action="{{ route('companies.show', $company) }}" class="cp-job-filter" id="cpJobFilter">
                            <input type="hidden" name="tab" value="jobs">
                            <div class="cp-filter-search">
                                <i class="bi bi-search"></i>
                                <input type="text" name="jq" value="{{ request('jq') }}" placeholder="Search job title or skill…">
                            </div>
                            <div class="cp-filter-row">
                                <select name="job_type" class="form-select form-select-sm">
                                    <option value="">All job types</option>
                                    @foreach($jobTypeOptions as $jt)<option value="{{ $jt->id }}" {{ request('job_type') == $jt->id ? 'selected' : '' }}>{{ $jt->name }}</option>@endforeach
                                </select>
                                <select name="work_mode" class="form-select form-select-sm">
                                    <option value="">All work modes</option>
                                    @foreach($workModeOptions as $wm)<option value="{{ $wm->id }}" {{ request('work_mode') == $wm->id ? 'selected' : '' }}>{{ $wm->name }}</option>@endforeach
                                </select>
                                <select name="experience" class="form-select form-select-sm">
                                    <option value="">Any experience</option>
                                    @foreach($expOptions as $el)<option value="{{ $el->id }}" {{ request('experience') == $el->id ? 'selected' : '' }}>{{ $el->name }}</option>@endforeach
                                </select>
                                <select name="sort" class="form-select form-select-sm">
                                    <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Latest first</option>
                                    <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest first</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                @if(request()->hasAny(['jq','job_type','work_mode','experience','remote','sort']))
                                <a href="{{ route('companies.show', $company) }}#cp-jobs" class="btn btn-sm btn-outline-secondary">Clear</a>
                                @endif
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remote" value="1" id="remoteOnly" {{ request()->boolean('remote') ? 'checked' : '' }}>
                                <label class="form-check-label small" for="remoteOnly">Remote only</label>
                            </div>
                        </form>

                        <div class="cp-jobs-list">
                            @forelse($activeJobs as $job)
                                @include('website.companies.partials.job-card')
                            @empty
                                <div class="cp-empty">
                                    <i class="bi bi-briefcase display-5 text-muted"></i>
                                    <h6 class="mt-2">No matching positions</h6>
                                    <p class="text-muted small mb-0">Try adjusting your filters — {{ $totalJobs }} open role{{ $totalJobs !== 1 ? 's' : '' }} at {{ $company->name }}.</p>
                                </div>
                            @endforelse
                        </div>
                        @if($activeJobs->hasPages())
                        <div class="mt-3">{{ $activeJobs->appends(request()->except('jobs_page'))->links() }}</div>
                        @endif
                    </div>
                </div>

                {{-- ── REVIEWS ── --}}
                <div id="cp-reviews" class="cp-section cp-anchor">
                    <div class="cp-card">
                        <div class="cp-card-head">
                            <h2 class="cp-card-title mb-0">Reviews & Ratings</h2>
                            @if($hasReviews)<a href="{{ route('companies.reviews', $company) }}" class="btn btn-sm btn-outline-primary">All reviews</a>@endif
                        </div>

                        @if($hasReviews)
                        <div class="cp-rating-summary">
                            <div class="cp-rating-big">
                                <div class="cp-rating-score">{{ number_format($rating['avg'], 1) }}</div>
                                <div class="cp-rating-stars">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi bi-star{{ $i <= round($rating['avg']) ? '-fill' : '' }}"></i>
                                    @endfor
                                </div>
                                <div class="text-muted small">{{ $rating['cnt'] }} review{{ $rating['cnt'] !== 1 ? 's' : '' }}</div>
                            </div>
                            <div class="cp-rating-bars">
                                @for($star = 5; $star >= 1; $star--)
                                @php $cnt = $ratingDist[$star] ?? 0; $pct = $rating['cnt'] ? round($cnt / $rating['cnt'] * 100) : 0; @endphp
                                <div class="cp-bar-row">
                                    <span class="cp-bar-label">{{ $star }} <i class="bi bi-star-fill"></i></span>
                                    <div class="cp-bar"><div class="cp-bar-fill" style="width: {{ $pct }}%"></div></div>
                                    <span class="cp-bar-count">{{ $cnt }}</span>
                                </div>
                                @endfor
                            </div>
                        </div>
                        @else
                        <div class="cp-empty">
                            <i class="bi bi-chat-square-heart display-5 text-muted"></i>
                            <h6 class="mt-2">No reviews yet</h6>
                            <p class="text-muted small">Be the first to share your experience working with {{ $company->name }}.</p>
                        </div>
                        @endif

                        <div class="cp-reviews-list">
                            @forelse($reviews as $review)
                            <div class="cp-review">
                                <div class="cp-review-head">
                                    @if($review->is_anonymous)
                                        <div class="cp-review-avatar"><i class="bi bi-person"></i></div>
                                    @elseif($review->user?->avatar)
                                        <img src="{{ asset('storage/'.$review->user->avatar) }}" class="cp-review-avatar" alt="">
                                    @else
                                        <div class="cp-review-avatar cp-review-avatar-fallback">{{ strtoupper(substr($review->user?->name ?? 'A', 0, 1)) }}</div>
                                    @endif
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold">{{ $review->is_anonymous ? 'Anonymous' : $review->user?->name }}</div>
                                        <div class="cp-review-stars">
                                            @for($i = 1; $i <= 5; $i++)<i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>@endfor
                                            <span class="text-muted small ms-2">{{ $review->created_at->format('M d, Y') }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="fw-semibold mt-2">{{ $review->title }}</div>
                                <p class="cp-review-text">{{ $review->review }}</p>
                                @if($review->pros || $review->cons)
                                <div class="cp-review-proscons">
                                    @if($review->pros)<div class="cp-pro"><i class="bi bi-hand-thumbs-up"></i> {{ $review->pros }}</div>@endif
                                    @if($review->cons)<div class="cp-con"><i class="bi bi-hand-thumbs-down"></i> {{ $review->cons }}</div>@endif
                                </div>
                                @endif
                            </div>
                            @empty
                            @endforelse
                        </div>
                        @if($reviews->hasPages())
                        <div class="mt-3">{{ $reviews->appends(request()->except('reviews_page'))->links() }}</div>
                        @endif

                        {{-- Write review --}}
                        @auth
                        @if(auth()->user()->isCandidate())
                        <div class="cp-review-form-wrap">
                            <h6 class="fw-bold mb-3">Write a Review</h6>
                            <form method="POST" action="{{ route('companies.review.store', $company) }}">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <select name="rating" class="form-select" required>
                                            <option value="">Your rating</option>
                                            @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} ★</option>@endfor
                                        </select>
                                    </div>
                                    <div class="col-md-8"><input name="title" class="form-control" placeholder="Review title" required maxlength="150"></div>
                                    <div class="col-12"><textarea name="review" class="form-control" rows="3" placeholder="Your experience working with {{ $company->name }}…" required maxlength="3000"></textarea></div>
                                    <div class="col-md-6"><input name="pros" class="form-control" placeholder="Pros (optional)"></div>
                                    <div class="col-md-6"><input name="cons" class="form-control" placeholder="Cons (optional)"></div>
                                    <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_anonymous" id="anon" value="1">
                                            <label class="form-check-label small" for="anon">Post anonymously</label>
                                        </div>
                                        <button class="btn btn-primary btn-sm">Submit Review</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        @endif
                        @endauth
                    </div>
                </div>

                {{-- ── GALLERY ── --}}
                @if($hasGallery)
                <div id="cp-gallery" class="cp-section cp-anchor">
                    <div class="cp-card">
                        <h2 class="cp-card-title">Gallery</h2>
                        <div class="cp-gallery-grid">
                            @foreach($company->gallery as $img)
                            <figure class="cp-gallery-item">
                                <img src="{{ asset('storage/'.$img->image) }}" alt="{{ $img->caption ?: $company->name }}" loading="lazy">
                                @if($img->caption)<figcaption>{{ $img->caption }}</figcaption>@endif
                            </figure>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>

            {{-- ═══════ SIDEBAR ═══════ --}}
            <div class="col-lg-4">
                <div class="cp-sidebar">
                    <div class="cp-card">
                        <h3 class="cp-card-title">Company Information</h3>
                        <ul class="cp-info-list">
                            @if($company->industry?->name)
                            <li><i class="bi bi-diagram-3"></i><span class="cp-info-label">Industry</span><span class="cp-info-value">{{ $company->industry->name }}</span></li>
                            @endif
                            @if($company->company_size)
                            <li><i class="bi bi-people"></i><span class="cp-info-label">Company Size</span><span class="cp-info-value">{{ $company->company_size }}</span></li>
                            @endif
                            @if($company->headquarters)
                            <li><i class="bi bi-geo-alt"></i><span class="cp-info-label">Headquarters</span><span class="cp-info-value">{{ $company->headquarters }}</span></li>
                            @endif
                            @if($company->locations->count())
                            <li><i class="bi bi-pin-map"></i><span class="cp-info-label">Locations</span><span class="cp-info-value">{{ $company->locations->pluck('name')->filter()->implode(', ') ?: $company->locations->count() . ' location' . ($company->locations->count() !== 1 ? 's' : '') }}</span></li>
                            @endif
                            @if($company->established_year)
                            <li><i class="bi bi-calendar3"></i><span class="cp-info-label">Founded</span><span class="cp-info-value">{{ $company->established_year }}</span></li>
                            @endif
                            <li><i class="bi bi-briefcase"></i><span class="cp-info-label">Open Positions</span><span class="cp-info-value">{{ $totalJobs }}</span></li>
                            <li><i class="bi bi-person-plus"></i><span class="cp-info-label">Followers</span><span class="cp-info-value">{{ number_format($company->followers_count) }}</span></li>
                            <li>
                                <i class="bi bi-patch-check"></i><span class="cp-info-label">Verification</span>
                                <span class="cp-info-value">
                                    @if($verified)<span class="cp-badge cp-badge-verified">Verified</span>
                                    @else<span class="cp-badge cp-badge-pending">Not verified</span>@endif
                                </span>
                            </li>
                            @if($company->website)
                            <li>
                                <i class="bi bi-globe"></i><span class="cp-info-label">Website</span>
                                <span class="cp-info-value"><a href="{{ $company->website }}" target="_blank" rel="noopener noreferrer">{{ $domain ?: 'Visit site' }} <i class="bi bi-box-arrow-up-right"></i></a></span>
                            </li>
                            @endif
                            @if($company->email)
                            <li><i class="bi bi-envelope"></i><span class="cp-info-label">Email</span><span class="cp-info-value"><a href="mailto:{{ $company->email }}">{{ $company->email }}</a></span></li>
                            @endif
                            @if($company->phone)
                            <li><i class="bi bi-telephone"></i><span class="cp-info-label">Phone</span><span class="cp-info-value">{{ $company->phone }}</span></li>
                            @endif
                        </ul>

                        @if(count($socialLinks))
                        <div class="cp-socials">
                            @foreach($socialLinks as $network => $url)
                                @if($url)
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="cp-social" title="{{ ucfirst($network) }}">
                                    <i class="bi bi-{{ match(strtolower($network)) { 'linkedin' => 'linkedin', 'twitter', 'x' => 'twitter-x', 'facebook' => 'facebook', 'instagram' => 'instagram', 'youtube' => 'youtube', default => 'link-45deg' } }}"></i>
                                </a>
                                @endif
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════ RELATED COMPANIES ═══════════ --}}
@if($relatedCompanies->count())
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Similar Companies</h2>
            <a href="{{ route('companies.index') }}" class="btn btn-outline-primary btn-sm">All companies →</a>
        </div>
        <div class="row g-4">
            @foreach($relatedCompanies as $rc)
            <div class="col-md-4">
                <a href="{{ route('companies.show', $rc) }}" class="company-card">
                    <div class="company-logo-wrap" style="background: {{ \App\Support\CardArt::bg($rc->industry?->name ?? $rc->name) }}">
                        @if($rc->logo)<img src="{{ asset('storage/'.$rc->logo) }}" alt="{{ $rc->name }}">@else<div class="company-avatar" style="background: {{ \App\Support\CardArt::bg($rc->name) }}">{{ strtoupper(substr($rc->name, 0, 1)) }}</div>@endif
                    </div>
                    <div class="company-info">
                        <div class="company-name">{{ $rc->name }}
                            @if($rc->verification_status === 'verified')<i class="bi bi-patch-check-fill text-primary"></i>@endif
                        </div>
                        <div class="company-meta">{{ $rc->industry?->name ?? 'Various' }} · {{ $rc->headquarters ?? 'India' }}</div>
                        <div class="company-jobs">{{ $rc->jobs_count }} open position{{ $rc->jobs_count !== 1 ? 's' : '' }}</div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ── Read more / less ──
    var about = document.getElementById('aboutText');
    var toggle = document.getElementById('aboutToggle');
    if (about && toggle) {
        if (about.scrollHeight > 180) {
            about.classList.add('clamped');
            toggle.style.display = 'inline-block';
            toggle.addEventListener('click', function () {
                var open = about.classList.toggle('open');
                toggle.textContent = open ? 'Read less' : 'Read more';
            });
        }
    }

    // ── Scrollspy tabs ──
    var tabLinks = document.querySelectorAll('.cp-tab');
    var sections = [];
    tabLinks.forEach(function (a) {
        var el = document.querySelector(a.getAttribute('href'));
        if (el) sections.push({ link: a, el: el });
    });
    function spy() {
        var pos = window.scrollY + 140;
        var current = sections[0];
        sections.forEach(function (s) { if (s.el.offsetTop <= pos) current = s; });
        tabLinks.forEach(function (a) { a.classList.remove('active'); });
        if (current) current.link.classList.add('active');
    }
    window.addEventListener('scroll', spy, { passive: true });
    spy();

    // ── Share ──
    document.querySelectorAll('.cp-share-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.dataset.url;
            if (navigator.share) {
                navigator.share({ title: btn.dataset.name, url: url });
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(function () {
                    btn.innerHTML = '<i class="bi bi-check-lg"></i><span class="d-none d-sm-inline ms-1">Copied</span>';
                    setTimeout(function () { btn.innerHTML = '<i class="bi bi-share"></i><span class="d-none d-sm-inline ms-1">Share</span>'; }, 1800);
                });
            }
        });
    });
});
</script>
@endpush
