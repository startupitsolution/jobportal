@extends('layouts.website')
@section('title', 'Find Your Dream Job')

@php
    $hasPlayStore = !empty($playStoreUrl ?? null) && trim($playStoreUrl) !== '#';
    $hasAppStore = !empty($appStoreUrl ?? null) && trim($appStoreUrl) !== '#';
@endphp

@section('content')
{{-- ═══════════════ HERO (Naukri-style, centered) ═══════════════ --}}
@if($sections->has('hero'))
@php
    $heroCfg = $sections['hero']?->config ?? [];
    $heroHeading = $heroCfg['heading'] ?? 'Find your dream job now';
    $liveJobCount = (int) ($stats['active_jobs'] ?? 0);
    $heroSub = $heroCfg['subheading'] ?? ($liveJobCount > 0
        ? number_format($liveJobCount) . '+ jobs for you to explore'
        : 'Discover exciting career opportunities from leading companies.');
    $showSearch = ($heroCfg['show_search'] ?? '1') !== '0';
    $showPopular = ($heroCfg['show_popular'] ?? '1') !== '0';
    $heroCtaText = $heroCfg['cta_text'] ?? null;
    $heroCtaLink = $heroCfg['cta_link'] ?? null;
    $heroBadge = $heroCfg['badge'] ?? null;
    $heroImgAlt = $heroCfg['image_alt'] ?? 'Professionals collaborating in a modern office';
@endphp
<section class="nk-hero">
    <div class="container">
        <div class="nk-hero-main">
            @if($heroBadge)
            <span class="nk-hero-badge"><i class="bi bi-briefcase"></i> {{ $heroBadge }}</span>
            @endif
            <h1 class="nk-hero-title">{!! nl2br(e($heroHeading)) !!}</h1>
            @if($heroSub)<p class="nk-hero-sub">{{ $heroSub }}</p>@endif

            @if($showSearch)
            {{-- Unified pill search bar --}}
            <form action="{{ route('jobs.index') }}" method="GET" class="nk-search-wrap" role="search">
                <div class="nk-search-field">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" placeholder="Enter skills / designations / companies" value="{{ request('q') }}" data-autocomplete="jobs" autocomplete="off">
                </div>
                <select name="experience_levels[]" class="form-select hero-exp-select nk-search-field" aria-label="Experience level">
                    <option value="">Select experience</option>
                    @foreach($experienceLevels ?? [] as $level)
                        <option value="{{ $level->id }}">{{ $level->name }}</option>
                    @endforeach
                </select>
                <div class="nk-search-field">
                    <i class="bi bi-geo-alt"></i>
                    <input type="text" name="location" placeholder="Enter location" value="{{ request('location') }}">
                </div>
                <button type="submit" class="nk-search-btn">Search</button>
            </form>
            @endif

            @if($showPopular && ($popularCategories ?? collect())->count())
            <div class="nk-hero-chips">
                <a href="{{ route('jobs.remote') }}" class="nk-chip">
                    <span class="ic"><i class="bi bi-house"></i></span><span>Remote</span><i class="bi bi-chevron-right"></i>
                </a>
                @foreach($popularCategories->take(10) as $cat)
                <a href="{{ route('jobs.by-category', ['category' => $cat->slug]) }}" class="nk-chip">
                    <span class="ic"><i class="bi {{ \App\Support\CardArt::icon($cat->name, $cat->icon ?? null) }}"></i></span><span>{{ $cat->name }}</span><i class="bi bi-chevron-right"></i>
                </a>
                @endforeach
            </div>
            @endif

            @if($heroCtaText && $heroCtaLink)
            <div class="nk-hero-cta">
                <a href="{{ $heroCtaLink }}" class="nk-cta-link">{{ $heroCtaText }} <i class="bi bi-arrow-right"></i></a>
            </div>
            @endif
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ JOBS FOR YOU (Naukri-style rows) ═══════════════ --}}
@if($sections->has('latest_jobs') && isset($latestJobs) && $latestJobs->count())
<section class="nk-jobs-section nk-band">
    <div class="container">
        <div class="nk-section-head">
            <div>
                <h2 class="nk-section-title">{{ $sections['latest_jobs']?->title ?? 'Latest Jobs' }}</h2>
                <p class="nk-section-sub">Fresh openings from verified employers</p>
            </div>
            <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary btn-sm">View all jobs →</a>
        </div>
        <div class="nk-jobs-list">
            @foreach($latestJobs->take(6) as $job)
            @php
                $jlogo = \App\Support\CardArt::for($job->company?->name ?? $job->title);
            @endphp
            <a href="{{ route('jobs.show', $job) }}" class="nk-job-row">
                <div class="nk-job-logo">
                    @if($job->company?->logo)
                        <img src="{{ asset('storage/'.$job->company->logo) }}" alt="{{ $job->company->name }}" loading="lazy">
                    @else
                        <span class="ini" style="background: {{ $jlogo['gradient'] }}">{{ strtoupper(substr($job->company?->name ?? $job->title, 0, 1)) }}</span>
                    @endif
                </div>
                <div class="nk-job-main">
                    <div class="nk-job-title">
                        {{ $job->title }}
                        @if($job->company?->verification_status === 'verified')<i class="bi bi-patch-check-fill verified"></i>@endif
                    </div>
                    <div class="nk-job-sub">
                        @if($job->company)<span>{{ $job->company->name }}</span>@endif
                        @if($job->location)<span><i class="bi bi-geo-alt"></i>{{ $job->location }}</span>@endif
                        @if($job->jobType?->name)<span><i class="bi bi-briefcase"></i>{{ $job->jobType->name }}</span>@endif
                        @if($job->workMode?->name)<span><i class="bi bi-laptop"></i>{{ $job->workMode->name }}</span>@endif
                        <span><i class="bi bi-clock-history"></i>{{ $job->published_at?->diffForHumans() }}</span>
                    </div>
                </div>
                <div class="nk-job-side">
                    <div class="nk-job-salary">{{ $job->formatted_salary ?? '' }}</div>
                    <div class="nk-job-tags">
                        @if($job->is_featured)<span class="nk-tag featured">Featured</span>@endif
                        @if($job->is_remote)<span class="nk-tag remote">Remote</span>@endif
                        @if($job->is_fresher_friendly)<span class="nk-tag fresher">Fresher</span>@endif
                        @if($job->is_internship)<span class="nk-tag intern">Internship</span>@endif
                    </div>
                </div>
            </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ STATS BAND ═══════════════ --}}
@if($sections->has('stats') && isset($stats))
<section class="section pt-0">
    <div class="container">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="kpi-card h-100">
                    <div class="kpi-icon kpi-purple"><i class="bi bi-briefcase"></i></div>
                    <div><div class="kpi-value">{{ number_format($stats['active_jobs']) }}</div><div class="kpi-label">Active Jobs</div></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-card h-100">
                    <div class="kpi-icon kpi-blue"><i class="bi bi-building"></i></div>
                    <div><div class="kpi-value">{{ number_format($stats['companies']) }}</div><div class="kpi-label">Companies</div></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-card h-100">
                    <div class="kpi-icon kpi-teal"><i class="bi bi-people"></i></div>
                    <div><div class="kpi-value">{{ number_format($stats['candidates']) }}</div><div class="kpi-label">Candidates</div></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-card h-100">
                    <div class="kpi-icon kpi-green"><i class="bi bi-trophy"></i></div>
                    <div><div class="kpi-value">{{ number_format($stats['placements']) }}</div><div class="kpi-label">Successful Hires</div></div>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ TOP COMPANIES HIRING NOW (Naukri-style chips) ═══════════════ --}}
@if($sections->has('popular_categories') && isset($popularCategories) && $popularCategories->count())
<section class="nk-jobs-section nk-band-alt" style="padding-top:1.6rem;">
    <div class="container">
        <div class="nk-section-head">
            <div>
                <h2 class="nk-section-title">{{ $sections['popular_categories']?->title ?? 'Top categories hiring now' }}</h2>
                <p class="nk-section-sub">Explore openings by field</p>
            </div>
        </div>
        <div class="nk-hiring-grid">
            @foreach($popularCategories->take(10) as $cat)
            <a href="{{ route('jobs.by-category', ['category' => $cat->slug]) }}" class="nk-hiring-chip">
                <span class="nm">{{ $cat->name }}</span>
                <span class="ct"><b>{{ number_format($cat->jobs_count) }}</b> hiring</span>
            </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ CATEGORIES ═══════════════ --}}
@if($sections->has('popular_categories') && isset($popularCategories))
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ $sections['popular_categories']?->title ?? 'Popular Categories' }}</h2>
                <p class="section-subtitle">{{ $sections['popular_categories']?->subtitle ?? 'Explore opportunities by field' }}</p>
            </div>
            <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary btn-sm">View all →</a>
        </div>
        <div class="row g-3">
            @foreach($popularCategories as $cat)
            <div class="col-6 col-md-4 col-lg-3">
                <a href="{{ route('jobs.by-category', ['category' => $cat->slug]) }}" class="category-card h-100">
                    @php $art = \App\Support\CardArt::for($cat->name, $cat->icon ?? null); @endphp
                    <span class="category-art" style="background: {{ $art['gradient'] }}"><i class="bi {{ $art['icon'] }}"></i></span>
                    <div class="category-name">{{ $cat->name }}</div>
                    <div class="category-count">{{ number_format($cat->jobs_count) }} jobs</div>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ FEATURED COMPANIES (Naukri-style, filterable) ═══════════════ --}}
@if($sections->has('top_companies') && isset($topCompanies) && $topCompanies->count())
@php
    $companyIndustries = $topCompanies->pluck('industry.name')->filter()->unique()->take(4);
@endphp
<section class="section section-alt nk-topco-section">
    <div class="container">
        <h2 class="nk-topco-title">{{ $sections['top_companies']?->title ?? 'Featured companies actively hiring' }}</h2>
        @if($companyIndustries->count() > 1)
        <div class="nk-filter-pills" id="topcoFilters">
            <button type="button" class="pill active" data-filter="all">All</button>
            @foreach($companyIndustries as $ind)
            <button type="button" class="pill" data-filter="{{ Str::slug($ind) }}">{{ $ind }}</button>
            @endforeach
        </div>
        @endif
        <div class="nk-topco-grid" id="topcoGrid">
            @foreach($topCompanies as $company)
            @php
                $hasRating = ($company->reviews_count ?? 0) > 0 && (float) $company->rating > 0;
                $tcDesc = $company->description
                    ? Str::limit($company->description, 90)
                    : ($company->industry?->name ?? 'Leading employer') . ($company->headquarters ? ' · ' . $company->headquarters : '');
            @endphp
            <div class="nk-topco-card" data-industry="{{ Str::slug($company->industry?->name ?? '') }}">
                <div class="tc-logo-wrap">
                    @if($company->logo)
                        <img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }} logo" loading="lazy">
                    @else
                        <span class="tc-initial" style="background: {{ \App\Support\CardArt::bg($company->name) }}">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                    @endif
                </div>
                <div class="tc-name">
                    {{ $company->name }}
                    @if($company->verification_status === 'verified')<i class="bi bi-patch-check-fill tc-verified"></i>@endif
                </div>
                @if($hasRating)
                <div class="tc-rating"><i class="bi bi-star-fill"></i> {{ number_format((float) $company->rating, 1) }} <span>{{ number_format($company->reviews_count) }} reviews</span></div>
                @endif
                <p class="tc-desc">{{ $tcDesc }}</p>
                <a href="{{ route('companies.show', $company) }}" class="tc-btn">View jobs</a>
            </div>
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('companies.index') }}" class="btn btn-outline-primary">View all companies</a>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ SPONSORED BANNERS (Naukri-style promo slider) ═══════════════ --}}
@php
    $heroCfgPromo = $sections['hero']?->config ?? [];
    $promoBanners = ($banners ?? collect())->filter(fn ($b) => !empty($b->image))->values();
    $promoSingle = !empty($heroCfgPromo['hero_image']) ? asset('storage/'.$heroCfgPromo['hero_image']) : null;
    $promoImgMobile = !empty($heroCfgPromo['mobile_image']) ? asset('storage/'.$heroCfgPromo['mobile_image']) : null;
@endphp
@if($promoBanners->count() || $promoSingle)
<section class="nk-hero-banners">
    <div class="container">
        <div class="nk-hero-visual">
            @if($promoBanners->count() > 1)
            <div class="nk-promo-slider" data-hero-slider>
                @foreach($promoBanners as $si => $b)
                <div class="nk-promo-slide {{ $si === 0 ? 'active' : '' }}" style="background-image: url('{{ asset('storage/'.$b->image) }}')">
                    <div class="nk-promo-inner">
                        <div class="nk-promo-brand">
                            <span class="pl">{{ strtoupper(substr($b->title, 0, 1)) }}</span>
                            @if($b->subtitle)<span class="pn">{{ $b->subtitle }}</span>@endif
                        </div>
                        <h3 class="nk-promo-title">{{ $b->title }}</h3>
                        @if($b->link_url)
                            @php $ext = Str::startsWith($b->link_url, ['http://', 'https://']); @endphp
                            <a href="{{ $b->link_url }}" class="nk-promo-btn" @if($ext) target="_blank" rel="noopener" @endif>{{ $b->link_text ?: 'View jobs' }}</a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
            <div class="nk-hero-dots">
                @foreach($promoBanners as $si => $b)
                <button type="button" class="dot {{ $si === 0 ? 'active' : '' }}" data-slide="{{ $si }}" aria-label="Go to banner {{ $si + 1 }}"></button>
                @endforeach
            </div>
            @elseif($promoBanners->count() === 1)
            @php $b = $promoBanners->first(); @endphp
            <div class="nk-promo-slide active" style="background-image: url('{{ asset('storage/'.$b->image) }}')">
                <div class="nk-promo-inner">
                    <div class="nk-promo-brand">
                        <span class="pl">{{ strtoupper(substr($b->title, 0, 1)) }}</span>
                        @if($b->subtitle)<span class="pn">{{ $b->subtitle }}</span>@endif
                    </div>
                    <h3 class="nk-promo-title">{{ $b->title }}</h3>
                    @if($b->link_url)
                        @php $ext = Str::startsWith($b->link_url, ['http://', 'https://']); @endphp
                        <a href="{{ $b->link_url }}" class="nk-promo-btn" @if($ext) target="_blank" rel="noopener" @endif>{{ $b->link_text ?: 'View jobs' }}</a>
                    @endif
                </div>
            </div>
            @else
            <picture>
                @if($promoImgMobile && $promoImgMobile !== $promoSingle)
                <source media="(max-width: 767.98px)" srcset="{{ $promoImgMobile }}">
                @endif
                <img src="{{ $promoSingle }}" alt="{{ $heroCfgPromo['image_alt'] ?? 'Promotional banner' }}" class="nk-hero-img" loading="lazy">
            </picture>
            @endif
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ FEATURED JOBS ═══════════════ --}}
@if($sections->has('featured_jobs') && isset($featuredJobs) && $featuredJobs->count())
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ $sections['featured_jobs']?->title ?? 'Featured Jobs' }}</h2>
                <p class="section-subtitle">Premium opportunities from verified employers</p>
            </div>
            <a href="{{ route('jobs.featured') }}" class="btn btn-outline-primary btn-sm">View all →</a>
        </div>
        <div class="nk-feat-jobs" data-card-slider>
            <button type="button" class="nk-slider-btn prev" data-dir="-1" aria-label="Scroll left"><i class="bi bi-chevron-left"></i></button>
            <div class="nk-feat-track">
            @foreach($featuredJobs as $job)
            <div class="nk-feat-item">
                <div class="job-card-v2 featured h-100">
                    <span class="badge-featured">Featured</span>
                    <div class="job-card-v2-body">
                        <div class="job-card-v2-logo">
                            @if($job->company?->logo)
                                <img src="{{ asset('storage/'.$job->company->logo) }}" alt="{{ $job->company->name }}" loading="lazy">
                            @else
                                <div class="logo-fallback" style="background: {{ \App\Support\CardArt::bg($job->company?->name ?? $job->title) }}">{{ strtoupper(substr($job->company?->name ?? 'C', 0, 1)) }}</div>
                            @endif
                        </div>
                        <div class="job-card-v2-main">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('jobs.show', $job) }}" class="job-card-v2-title">{{ $job->title }}</a>
                                    <div class="job-card-v2-company">
                                        @if($job->company)<a href="{{ route('companies.show', $job->company) }}">{{ $job->company->name }}</a>@else<span>Confidential</span>@endif
                                        @if($job->company?->verification_status === 'verified')<i class="bi bi-patch-check-fill text-primary"></i>@endif
                                    </div>
                                </div>
                                <div class="d-flex gap-2 flex-shrink-0 align-items-center">
                                    @auth
                                    <button class="btn btn-sm btn-icon save-btn" data-job="{{ $job->id }}"
                                            data-save-url="{{ route('jobs.save', $job) }}" data-unsave-url="{{ route('jobs.unsave', $job) }}"
                                            data-saved="{{ in_array($job->id, $savedJobIds ?? []) ? 'true' : 'false' }}" title="Save job">
                                        <i class="bi {{ in_array($job->id, $savedJobIds ?? []) ? 'bi-bookmark-fill' : 'bi-bookmark' }}"></i>
                                    </button>
                                    @endauth
                                    <a href="{{ route('jobs.show', $job) }}" class="btn btn-sm btn-primary">View Details</a>
                                </div>
                            </div>

                            <div class="job-card-v2-meta">
                                <span><i class="bi bi-geo-alt"></i>{{ $job->location }}</span>
                                @if($job->experienceLevel?->name)<span><i class="bi bi-briefcase"></i>{{ $job->experienceLevel->name }}</span>@endif
                                <span><i class="bi bi-clock"></i>{{ $job->jobType?->name }}</span>
                                @if($job->workMode?->name)<span class="badge bg-primary-subtle text-primary">{{ $job->workMode->name }}</span>@endif
                                <span class="job-card-v2-salary">
                                    <i class="bi bi-currency-rupee"></i>{{ $job->formatted_salary ?? 'Salary not disclosed' }}
                                </span>
                            </div>

                            @if($job->skills->count())
                            <div class="job-card-v2-tags">
                                @foreach($job->skills->take(3) as $skill)
                                    <span class="skill-chip sm">{{ $skill->name }}</span>
                                @endforeach
                                @if($job->skills->count() > 3)<span class="skill-chip sm">+{{ $job->skills->count() - 3 }}</span>@endif
                            </div>
                            @endif

                            <div class="job-card-v2-footer">
                                <span class="job-flags">
                                    @if($job->is_remote)<span class="flag flag-remote">Remote</span>@endif
                                    @if($job->is_fresher_friendly)<span class="flag flag-fresher">Fresher</span>@endif
                                    @if($job->is_internship)<span class="flag flag-intern">Internship</span>@endif
                                    @if($job->is_open ?? true)<span class="flag flag-active">Actively hiring</span>@endif
                                </span>
                                <span class="job-posted">{{ $job->published_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
            </div>
            <button type="button" class="nk-slider-btn next" data-dir="1" aria-label="Scroll right"><i class="bi bi-chevron-right"></i></button>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ RECOMMENDED / FRESH OPPORTUNITIES ═══════════════ --}}
@if($sections->has('recommended_jobs') && isset($recommendedJobs) && $recommendedJobs->count())
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Fresh Opportunities</h2>
                <p class="section-subtitle">{{ $sections['recommended_jobs']?->subtitle ?? 'New openings you might like — updated regularly' }}</p>
            </div>
            <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary btn-sm">View all →</a>
        </div>
        <div class="row g-4">
            @foreach($recommendedJobs as $job)
                @include('website.jobs.partials.card', ['job' => $job, 'cardCol' => 'col-md-6 col-lg-4'])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ JOBS BY CITY ═══════════════ --}}
@if($sections->has('jobs_by_city') && isset($popularCities) && $popularCities->count())
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ $sections['jobs_by_city']?->title ?? 'Jobs by City' }}</h2>
                <p class="section-subtitle">Browse openings in popular locations</p>
            </div>
        </div>
        <div class="row g-2">
            @foreach($popularCities as $city)
            <div class="col-6 col-md-4 col-lg-3">
                <a href="{{ route('jobs.index', ['city_id' => $city->id]) }}" class="city-chip justify-content-between w-100">
                    <span><i class="bi bi-geo-alt"></i>{{ $city->name }}</span>
                    <span>{{ number_format($city->jobs_count) }}</span>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ REMOTE / FRESHER / HIGH SALARY ═══════════════ --}}
@if(($sections->has('remote_jobs') || $sections->has('fresher_jobs') || $sections->has('high_salary_jobs'))
    && (isset($remoteJobs) || isset($fresherJobs) || isset($highSalaryJobs)))
<section class="section">
    <div class="container">
        <div class="row g-4">
            @if($sections->has('remote_jobs') && isset($remoteJobs) && $remoteJobs->count())
            <div class="col-lg-4">
                <h5 class="mb-3"><i class="bi bi-wifi text-primary"></i> Remote Jobs</h5>
                <div class="job-list-mini">
                    @foreach($remoteJobs->take(3) as $job)
                        @include('website.jobs.partials.mini-card')
                    @endforeach
                </div>
                <a href="{{ route('jobs.remote') }}" class="btn btn-outline-primary btn-sm w-100 mt-2">All remote jobs</a>
            </div>
            @endif
            @if($sections->has('fresher_jobs') && isset($fresherJobs) && $fresherJobs->count())
            <div class="col-lg-4">
                <h5 class="mb-3"><i class="bi bi-mortarboard text-primary"></i> Fresher Friendly</h5>
                <div class="job-list-mini">
                    @foreach($fresherJobs->take(3) as $job)
                        @include('website.jobs.partials.mini-card')
                    @endforeach
                </div>
                <a href="{{ route('jobs.fresher') }}" class="btn btn-outline-primary btn-sm w-100 mt-2">All fresher jobs</a>
            </div>
            @endif
            @if($sections->has('high_salary_jobs') && isset($highSalaryJobs) && $highSalaryJobs->count())
            <div class="col-lg-4">
                <h5 class="mb-3"><i class="bi bi-currency-rupee text-primary"></i> High Salary</h5>
                <div class="job-list-mini">
                    @foreach($highSalaryJobs->take(3) as $job)
                        @include('website.jobs.partials.mini-card')
                    @endforeach
                </div>
                <a href="{{ route('jobs.high-salary') }}" class="btn btn-outline-primary btn-sm w-100 mt-2">Top paying jobs</a>
            </div>
            @endif
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ BROWSE BY INDUSTRY ═══════════════ --}}
@if($sections->has('browse_industries') && isset($industries) && $industries->count())
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title mb-4">{{ $sections['browse_industries']?->title ?? 'Browse by Industry' }}</h2>
        <div class="row g-2">
            @foreach($industries as $ind)
            <div class="col-6 col-md-4 col-lg-3">
                <a href="{{ route('jobs.index', ['industry' => $ind->slug]) }}" class="industry-chip">
                    @php $art = \App\Support\CardArt::for($ind->name); @endphp
                    <span class="ind-art" style="background: {{ $art['gradient'] }}"><i class="bi {{ $art['icon'] }}"></i></span>
                    {{ $ind->name }} <span>{{ $ind->jobs_count }}</span>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ RESUME BUILDER PROMO ═══════════════ --}}
@if($sections->has('resume_builder_promo'))
<section class="section">
    <div class="container">
        <div class="gradient-card">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <span class="badge bg-white text-primary mb-3" style="font-size:.75rem">Resume Builder</span>
                    <h3 class="mb-3">Create a Professional Resume That Gets Noticed</h3>
                    <p class="mb-4" style="opacity:.9">Choose from {{ $resumeTemplateCount ?? 0 }} professional templates, fill in your details and download a polished PDF — start free.</p>
                    <ul class="list-unstyled mb-4">
                        <li class="mb-2"><i class="bi bi-check-circle-fill me-2"></i>{{ $resumeTemplateCount ?? 0 }}+ resume templates to choose from</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill me-2"></i>ATS-friendly formatting</li>
                        <li class="mb-2"><i class="bi bi-check-circle-fill me-2"></i>One-click PDF export</li>
                    </ul>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route('resume-builder') }}" class="btn btn-light btn-lg"><i class="bi bi-magic me-1"></i>Build My Resume</a>
                        <a href="{{ route('pricing') }}" class="btn btn-outline-light btn-lg">View Pricing</a>
                    </div>
                </div>
                <div class="col-lg-5">
                    @if(isset($resumeTemplates) && $resumeTemplates->count())
                    <div class="row g-2">
                        @foreach($resumeTemplates as $t)
                        <div class="col-6">
                            <div class="template-card h-100">
                                @if($t->preview_image)
                                    <img src="{{ asset('storage/'.$t->preview_image) }}" class="template-thumb" alt="{{ $t->name }} resume template" loading="lazy">
                                @else
                                <div class="template-thumb resume-mock" style="--mock-grad: {{ \App\Support\CardArt::bg($t->name) }}">
                                    <div class="rm-doc">
                                        <div class="rm-bar"></div>
                                        <div class="rm-name"></div>
                                        <div class="rm-line w70"></div>
                                        <div class="rm-gap"></div>
                                        <div class="rm-sec"></div>
                                        <div class="rm-line"></div>
                                        <div class="rm-line w80"></div>
                                        <div class="rm-line w60"></div>
                                    </div>
                                </div>
                                @endif
                                <div class="template-body"><h6 class="mb-0">{{ $t->name }}</h6></div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="d-none d-lg-flex justify-content-center">
                        <img src="{{ asset('img/team-meeting-2.jpg') }}" alt="Team reviewing resumes" class="rounded-4 shadow" style="width:82%;object-fit:cover;max-height:240px" loading="lazy">
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ HOW IT WORKS ═══════════════ --}}
@if($sections->has('how_it_works'))
<section class="section section-alt">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">{{ $sections['how_it_works']?->title ?? 'How It Works' }}</h2>
            <p class="section-subtitle">Get hired in three simple steps</p>
        </div>
        <div class="row g-4">
            @php
                $steps = [
                    ['img' => 'img/home-office.jpg',      'alt' => 'Building your profile',  'title' => 'Build Your Profile',      'desc' => 'Create your profile, upload your resume, and showcase your skills to thousands of employers.'],
                    ['img' => 'img/team-meeting-2.jpg',   'alt' => 'Getting discovered',      'title' => 'Apply & Get Discovered',  'desc' => 'Apply to curated jobs or let verified companies find you through our talent search.'],
                    ['img' => 'img/interview.jpg',        'alt' => 'Interview and offer',     'title' => 'Interview & Get Hired',   'desc' => 'Track applications, attend interviews, receive offers and land your dream job.'],
                ];
            @endphp
            @foreach($steps as $i => $step)
            <div class="col-md-4">
                <div class="how-card h-100">
                    <div class="how-card-img">
                        <img src="{{ asset($step['img']) }}" alt="{{ $step['alt'] }}" loading="lazy">
                        <span class="how-num how-num-overlay">{{ $i + 1 }}</span>
                    </div>
                    <div class="how-card-body text-center">
                        <h6>{{ $step['title'] }}</h6>
                        <p>{{ $step['desc'] }}</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ CAREER RESOURCES ═══════════════ --}}
@if($sections->has('career_blogs') && isset($blogs) && $blogs->count())
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ $sections['career_blogs']?->title ?? 'Career Tips & Insights' }}</h2>
                <p class="section-subtitle">Guides, salary insights and interview prep</p>
            </div>
            <a href="{{ route('career-resources') }}" class="btn btn-outline-primary btn-sm">Career resources →</a>
        </div>
        <div class="row g-4">
            @foreach($blogs as $blog)
            <div class="col-md-4">
                <a href="{{ route('blogs.show', $blog) }}" class="blog-card h-100">
                    @if($blog->cover_image)<img src="{{ asset('storage/'.$blog->cover_image) }}" class="blog-cover" alt="{{ $blog->title }}" loading="lazy">
                    @else<div class="blog-cover blog-cover-art" style="background: {{ \App\Support\CardArt::bg($blog->category ?? $blog->title) }}"><i class="bi {{ \App\Support\CardArt::icon($blog->category ?? $blog->title) }}"></i></div>@endif
                    <div class="blog-body">
                        <span class="blog-category">{{ $blog->category ?? 'Career' }}</span>
                        <h5 class="blog-title">{{ $blog->title }}</h5>
                        <p class="blog-excerpt">{{ Str::limit($blog->excerpt, 120) }}</p>
                        <div class="blog-meta">{{ $blog->published_at?->format('M d, Y') }}</div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('career-resources') }}" class="btn btn-outline-primary">Explore all career resources</a>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ EMPLOYER CTA ═══════════════ --}}
@if($sections->has('employer_cta'))
<section class="section section-alt">
    <div class="container">
        <div class="card border-0 overflow-hidden">
            <div class="row g-0 align-items-center">
                <div class="col-lg-8 p-4 p-lg-5">
                    <span class="badge bg-primary-subtle text-primary mb-2">For Employers</span>
                    <h3 class="mb-2">Hire the Right Talent for Your Business</h3>
                    <p class="text-muted mb-4">{{ $sections['employer_cta']?->subtitle ?? 'Post jobs, search our candidate database, and hire verified professionals — all from one dashboard.' }}</p>
                    <div class="d-flex gap-2 flex-wrap">
                        @auth
                            @if(auth()->user()->isEmployer())
                                <a href="{{ route('employer.jobs.create') }}" class="btn btn-primary">Post a Job</a>
                                <a href="{{ route('employer.candidates.index') }}" class="btn btn-outline-primary">Search Candidates</a>
                            @else
                                <a href="{{ route('register', ['role' => 'employer']) }}" class="btn btn-primary">Post a Job — Free</a>
                                <a href="{{ route('candidates.index') }}" class="btn btn-outline-primary">Search Candidates</a>
                            @endif
                        @else
                            <a href="{{ route('register', ['role' => 'employer']) }}" class="btn btn-primary">Post a Job — Free</a>
                            <a href="{{ route('candidates.index') }}" class="btn btn-outline-primary">Search Candidates</a>
                        @endauth
                        <a href="{{ route('pricing', ['audience' => 'employer']) }}" class="btn btn-outline-primary">View Employer Plans</a>
                        @guest
                        <a href="{{ route('register', ['role' => 'employer']) }}" class="btn btn-link text-decoration-none">Register as Employer</a>
                        @endguest
                    </div>
                </div>
                <div class="col-lg-4 d-none d-lg-block p-0 overflow-hidden" style="min-height:220px">
                    <img src="{{ asset('img/deal.jpg') }}" alt="Successful hiring partnership" class="w-100 h-100" style="object-fit:cover" loading="lazy">
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ SUCCESS STORIES ═══════════════ --}}
@if($sections->has('success_stories') && isset($stats))
@php
    $ssSection = $sections['success_stories'];
    $ssConfig = $ssSection->config;
    if (is_string($ssConfig)) { $ssConfig = json_decode($ssConfig, true); }
    $ssBg = is_array($ssConfig) ? ($ssConfig['background_image'] ?? null) : null;
    $ssStat = function (string $key, $fallback) use ($ssConfig) {
        $override = is_array($ssConfig) ? ($ssConfig[$key] ?? null) : null;
        return $override !== null && $override !== '' ? $override : number_format($fallback);
    };
@endphp
<section class="section {{ $ssBg ? '' : 'section-alt' }}" @if($ssBg) style="background-image: linear-gradient(rgba(15,10,42,.72), rgba(15,10,42,.72)), url('{{ asset('storage/' . $ssBg) }}'); background-size: cover; background-position: center;" @endif>
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title {{ $ssBg ? 'text-white' : '' }}">{{ $ssSection?->title ?? 'Success Stories' }}</h2>
            <p class="section-subtitle {{ $ssBg ? 'text-white-50' : '' }}">Real hires made through {{ config('app.name') }}</p>
        </div>
        <div class="row g-4 justify-content-center">
            <div class="col-md-4"><div class="soft-card text-center"><div class="gradient-icon mx-auto mb-3"><i class="bi bi-briefcase"></i></div><div class="kpi-value">{{ $ssStat('stat_hires', $stats['placements'] ?? 0) }}</div><div class="text-muted small">Successful Hires</div></div></div>
            <div class="col-md-4"><div class="soft-card text-center"><div class="gradient-icon mx-auto mb-3"><i class="bi bi-building-check"></i></div><div class="kpi-value">{{ $ssStat('stat_companies', $stats['companies'] ?? 0) }}</div><div class="text-muted small">Companies Hiring</div></div></div>
            <div class="col-md-4"><div class="soft-card text-center"><div class="gradient-icon mx-auto mb-3"><i class="bi bi-person-check"></i></div><div class="kpi-value">{{ $ssStat('stat_candidates', $stats['candidates'] ?? 0) }}</div><div class="text-muted small">Candidates Placed</div></div></div>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ TESTIMONIALS ═══════════════ --}}
@if($sections->has('testimonials') && isset($testimonials) && $testimonials->count())
<section class="section">
    <div class="container">
        <h2 class="section-title text-center mb-5">{{ $sections['testimonials']?->title ?? 'Success Stories' }}</h2>
        <div class="row g-4 justify-content-center">
            @foreach($testimonials as $t)
            <div class="col-md-6 col-lg-4">
                <div class="testimonial-card h-100">
                    <div class="testimonial-quote">{{ $t->content }}</div>
                    <div class="testimonial-author">
                        @if($t->avatar)<img src="{{ asset('storage/'.$t->avatar) }}" alt="" loading="lazy">@endif
                        <div>
                            <strong>{{ $t->name }}</strong>
                            <div class="text-muted small">{{ $t->designation }}@if($t->company), {{ $t->company }}@endif</div>
                        </div>
                        @if($t->rating)<div class="ms-auto rating">{{ str_repeat('★', $t->rating) }}</div>@endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ FAQS ═══════════════ --}}
@if($sections->has('faqs') && isset($faqs) && $faqs->count())
<section class="section section-alt">
    <div class="container" style="max-width: 800px">
        <h2 class="section-title text-center mb-4">{{ $sections['faqs']?->title ?? 'Frequently Asked Questions' }}</h2>
        <div class="accordion" id="faqAccordion">
            @foreach($faqs as $i => $faq)
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button {{ $i !== 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}">
                        {{ $faq->question }}
                    </button>
                </h3>
                <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#faqAccordion">
                    <div class="accordion-body">{{ $faq->answer }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ APP DOWNLOAD ═══════════════ --}}
@if($sections->has('app_download'))
<section class="section">
    <div class="container">
        <div class="card border-0 overflow-hidden">
            <div class="row g-0 align-items-center">
                <div class="col-lg-7 order-lg-1 order-2 p-4 p-lg-5">
                    <h3 class="mb-2">{{ $sections['app_download']?->title ?? 'Take ' . config('app.name') . ' With You' }}</h3>
                    <p class="text-muted mb-4">{{ $sections['app_download']?->subtitle ?? 'Get job alerts and track your applications on the go.' }}</p>
                    @if($hasPlayStore || $hasAppStore)
                    <div class="d-flex gap-3 flex-wrap">
                        @if($hasPlayStore)
                        <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener" class="btn btn-dark"><i class="bi bi-google-play me-2"></i>Google Play</a>
                        @endif
                        @if($hasAppStore)
                        <a href="{{ $appStoreUrl }}" target="_blank" rel="noopener" class="btn btn-outline-dark"><i class="bi bi-apple me-2"></i>App Store</a>
                        @endif
                    </div>
                    @else
                    <p class="text-muted mb-0"><i class="bi bi-phone"></i> Our mobile app is coming soon — follow us for launch updates.</p>
                    @endif
                </div>
                <div class="col-lg-5 order-lg-2 order-1 overflow-hidden" style="min-height:200px">
                    <img src="{{ asset('img/home-office.jpg') }}" alt="Job seeker working on laptop" class="w-100 h-100" style="object-fit:cover" loading="lazy">
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ NEWSLETTER ═══════════════ --}}
@if($sections->has('newsletter'))
<section class="section section-alt">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7 text-center">
                <h2 class="section-title">{{ $sections['newsletter']?->title ?? 'Stay Ahead in Your Career' }}</h2>
                <p class="section-subtitle mb-4">Get the latest jobs, salary insights and career tips delivered to your inbox weekly.</p>
                <form action="{{ route('newsletter.subscribe') }}" method="POST" class="d-flex gap-2 justify-content-center flex-wrap">
                    @csrf
                    <input type="email" name="email" class="form-control" style="max-width:380px" placeholder="Enter your email address" required>
                    <button type="submit" class="btn btn-primary">Subscribe</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ FINAL CTA ═══════════════ --}}
<section class="cta-section">
    <div class="container text-center">
        <h2>Ready to find your next opportunity?</h2>
        <p>Join {{ number_format(($stats['candidates'] ?? 0)) }}+ professionals already on {{ config('app.name') }}.</p>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <a href="{{ route('register') }}" class="btn btn-light btn-lg">Get Started Free</a>
            <a href="{{ route('jobs.index') }}" class="btn btn-outline-light btn-lg">Browse Jobs</a>
        </div>
    </div>
</section>
@endsection

@push('styles')
<style>
    .hero-exp-select { max-width: none; }
    .hero-banner-carousel .carousel-caption { background: rgba(16,17,61,.55); border-radius: 0 0 .75rem .75rem; }
    .hero-banner-fallback { display:flex; align-items:center; justify-content:center; color:#fff; }

    a.nk-job-row { text-decoration: none; color: inherit; }
    .hero-banner-carousel .carousel-item img,
    .hero-banner-carousel .hero-banner-fallback {
        height: 300px; object-fit: cover;
        animation: heroBannerZoom 8s ease-in-out infinite alternate;
        transform-origin: center;
        will-change: transform;
    }
    @keyframes heroBannerZoom {
        from { transform: scale(1); }
        to   { transform: scale(1.12); }
    }
    .hero-banner-carousel .carousel-item.active img,
    .hero-banner-carousel .carousel-item.active .hero-banner-fallback { animation-play-state: running; }
    .hero-banner-carousel .carousel-item:not(.active) img,
    .hero-banner-carousel .carousel-item:not(.active) .hero-banner-fallback { animation-play-state: paused; }
    @media (max-width: 991.98px) {
        .hero-banner-carousel .carousel-item img,
        .hero-banner-carousel .hero-banner-fallback { height: 210px; }
        .hero-photo { height: 240px; }
        .hero-visual { min-height: 0; }
        .hero-card-1 { right: 4%; }
        .hero-card-2 { left: 4%; }
    }

    /* ── Featured companies (Naukri-style) ── */
    .nk-topco-title { text-align: center; font-size: clamp(1.3rem, 2.4vw, 1.6rem); font-weight: 800; color: #101828; }
    .nk-filter-pills { display: flex; justify-content: center; gap: .6rem; margin: 1.3rem 0 1.9rem; flex-wrap: wrap; }
    .nk-filter-pills .pill {
        border: 1.5px solid var(--border); background: #fff; border-radius: 999px;
        padding: .4rem 1.25rem; font-size: .84rem; font-weight: 700; color: #475467;
        cursor: pointer; transition: .15s;
    }
    .nk-filter-pills .pill:hover { border-color: var(--primary); color: var(--primary); }
    .nk-filter-pills .pill.active { border-color: var(--primary); color: var(--primary); box-shadow: 0 4px 14px rgba(36,71,245,.15); }
    .nk-topco-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; }
    @media (max-width: 1199.98px) { .nk-topco-grid { grid-template-columns: repeat(4, 1fr); } }
    @media (min-width: 768px) and (max-width: 991.98px) { .nk-topco-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 767.98px) {
        .nk-topco-grid { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; gap: .8rem; padding-bottom: .6rem; scrollbar-width: thin; }
        .nk-topco-card { min-width: 200px; scroll-snap-align: start; }
    }
    .nk-topco-card {
        background: #fff; border: 1px solid var(--border); border-radius: 16px;
        padding-bottom: 1.1rem; text-align: center; overflow: hidden;
        display: flex; flex-direction: column; transition: transform .2s, box-shadow .2s;
    }
    .nk-topco-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); }
    .nk-topco-card.tc-hide { display: none; }
    .tc-logo-wrap {
        height: 92px; background: #F8F9FC; border-bottom: 1px solid #F0F1F7;
        display: flex; align-items: center; justify-content: center;
    }
    .tc-logo-wrap img { max-height: 54px; max-width: 72%; object-fit: contain; }
    .tc-initial {
        width: 54px; height: 54px; border-radius: 14px; color: #fff;
        font-weight: 800; font-size: 1.4rem; display: flex; align-items: center; justify-content: center;
    }
    .tc-name {
        font-weight: 700; font-size: .95rem; margin-top: .8rem; padding: 0 .8rem;
        display: flex; align-items: center; justify-content: center; gap: .3rem;
    }
    .tc-verified { color: var(--primary); font-size: .85rem; }
    .tc-rating { font-size: .8rem; font-weight: 700; color: #B45309; margin-top: .3rem; }
    .tc-rating span { color: #98A2B3; font-weight: 600; }
    .tc-desc {
        font-size: .79rem; color: #667085; margin: .45rem .9rem 0; line-height: 1.5;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .tc-btn {
        margin: .9rem auto 0; display: inline-block; align-self: center;
        background: #F0F5FF; color: var(--primary); font-weight: 700; font-size: .82rem;
        padding: .45rem 1.4rem; border-radius: 999px; text-decoration: none; transition: .15s;
    }
    .tc-btn:hover { background: var(--primary); color: #fff; }

    /* ── Featured jobs horizontal slider ── */
    .nk-feat-jobs { position: relative; }
    .nk-feat-track {
        display: flex; gap: 1rem; overflow-x: auto;
        scroll-snap-type: x mandatory; scroll-behavior: smooth;
        scrollbar-width: none; padding: .3rem .1rem 1rem;
    }
    .nk-feat-track::-webkit-scrollbar { display: none; }
    .nk-feat-item { flex: 0 0 calc(33.333% - .7rem); scroll-snap-align: start; min-width: 0; }
    .nk-feat-item .job-card-v2 { height: 100%; }
    @media (min-width: 576px) and (max-width: 991.98px) { .nk-feat-item { flex-basis: calc(50% - .5rem); } }
    @media (max-width: 575.98px) { .nk-feat-item { flex-basis: 88%; } }
    .nk-slider-btn {
        position: absolute; top: 42%; transform: translateY(-50%); z-index: 3;
        width: 40px; height: 40px; border-radius: 50%; border: 1px solid var(--border);
        background: #fff; color: var(--primary); box-shadow: var(--shadow);
        display: flex; align-items: center; justify-content: center;
        cursor: pointer; font-size: 1rem; transition: .15s; padding: 0;
    }
    .nk-slider-btn:hover { background: var(--primary); color: #fff; }
    .nk-slider-btn.prev { left: -14px; }
    .nk-slider-btn.next { right: -14px; }
    .nk-slider-btn:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
    @media (max-width: 575.98px) {
        .nk-slider-btn { width: 34px; height: 34px; font-size: .85rem; }
        .nk-slider-btn.prev { left: -6px; }
        .nk-slider-btn.next { right: -6px; }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Featured companies industry filter
    var pills = document.querySelectorAll('#topcoFilters .pill');
    if (pills.length) {
        pills.forEach(function (p) {
            p.addEventListener('click', function () {
                pills.forEach(function (x) { x.classList.remove('active'); });
                p.classList.add('active');
                var f = p.dataset.filter;
                document.querySelectorAll('#topcoGrid .nk-topco-card').forEach(function (c) {
                    c.classList.toggle('tc-hide', f !== 'all' && c.dataset.industry !== f);
                });
            });
        });
    }
    // Horizontal card sliders (Featured Jobs etc.) — buttons + auto-scroll
    document.querySelectorAll('[data-card-slider]').forEach(function (wrap) {
        var track = wrap.querySelector('.nk-feat-track');
        if (!track) return;
        var paused = false;
        wrap.querySelectorAll('.nk-slider-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                track.scrollBy({ left: parseInt(btn.dataset.dir, 10) * track.clientWidth * 0.85, behavior: 'smooth' });
            });
        });
        var step = function () {
            if (paused || track.scrollWidth <= track.clientWidth + 4) return;
            var item = track.querySelector('.nk-feat-item');
            var gap = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 16;
            var w = item ? item.getBoundingClientRect().width + gap : track.clientWidth * 0.85;
            if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 8) {
                track.scrollTo({ left: 0, behavior: 'smooth' });
            } else {
                track.scrollBy({ left: w, behavior: 'smooth' });
            }
        };
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var timer = setInterval(step, 3500);
            ['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) {
                wrap.addEventListener(ev, function () { paused = true; }, { passive: true });
            });
            ['mouseleave', 'focusout', 'touchend'].forEach(function (ev) {
                wrap.addEventListener(ev, function () { paused = false; }, { passive: true });
            });
        }
    });
    document.querySelectorAll('[data-hero-slider]').forEach(function (slider) {
        var slides = slider.querySelectorAll('.nk-hero-slide, .nk-promo-slide');
        if (slides.length < 2) return;
        var wrap = slider.parentElement;
        var dots = wrap.querySelectorAll('.nk-hero-dots .dot');
        var current = 0, paused = false;
        var show = function (n) {
            var prev = current;
            current = ((n % slides.length) + slides.length) % slides.length;
            slides.forEach(function (s, k) {
                s.classList.toggle('active', k === current);
                s.classList.toggle('exit', k === prev && k !== current);
            });
            dots.forEach(function (d, k) { d.classList.toggle('active', k === current); });
        };
        // One persistent timer — a paused flag can't get permanently stuck the
        // way clearInterval/restart pairs could when events fire unbalanced.
        setInterval(function () {
            if (paused || document.hidden) return;
            show(current + 1);
        }, 5000);
        wrap.addEventListener('mouseenter', function () { paused = true; });
        wrap.addEventListener('mouseleave', function () { paused = false; });
        wrap.addEventListener('focusin', function () { paused = true; });
        wrap.addEventListener('focusout', function (e) {
            if (!wrap.contains(e.relatedTarget)) paused = false;
        });
        dots.forEach(function (d) {
            d.addEventListener('click', function () { show(parseInt(d.dataset.slide, 10)); });
        });
    });
});
</script>
@endpush
