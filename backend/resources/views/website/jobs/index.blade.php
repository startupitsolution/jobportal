@extends('layouts.website')
@section('title', 'Browse Jobs')
@section('meta_description', 'Search ' . number_format($total) . ' jobs from verified companies — filter by location, work mode, salary, experience and more.')

@php
    // Passed to the filters partial (collapsible Experience Level group)
    $experienceLevels = \App\Models\ExperienceLevel::where('is_active', true)->orderBy('sort_order')->get();

    // Badge count for the mobile Filters button (chips themselves render
    // inside partials/list so AJAX updates keep them in sync)
    $activeFilterCount = 0;
    foreach (['q', 'location', 'company', 'title', 'industry', 'qualification', 'min_salary', 'max_salary', 'posted_within', 'is_remote', 'remote', 'fresher', 'internship', 'featured', 'verified_company', 'sort'] as $k) {
        if (isset($filters[$k]) && $filters[$k] !== '' && $filters[$k] !== null && !($k === 'sort' && $filters[$k] === 'relevance')) $activeFilterCount++;
    }
    foreach (['categories', 'job_types', 'work_modes', 'experience_levels'] as $k) {
        $activeFilterCount += count(array_filter((array) ($filters[$k] ?? []), fn ($x) => $x !== '' && $x !== null));
    }
    if (!empty($filters['is_remote'])) $activeFilterCount = max(0, $activeFilterCount - (isset($filters['remote']) && $filters['remote'] !== '' ? 1 : 0));
@endphp

@section('content')
{{-- ═══════════ SLIM SEARCH BAR (Naukri-style) ═══════════ --}}
<section class="jp-searchbar">
    <div class="container">
        <form action="{{ route('jobs.index') }}" method="GET" class="hero-search jp-ajax-form" role="search">
            {{-- Preserve filters not represented in this form --}}
            @foreach($filters as $k => $v)
                @continue(in_array($k, ['q', 'location', 'categories', 'page'], true))
                @if(is_array($v))
                    @foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
                @else
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endif
            @endforeach
            <div class="search-field search-field-ac">
                <i class="bi bi-search"></i>
                <input type="text" name="q" placeholder="Job title, skill, or company" value="{{ $filters['q'] ?? '' }}" data-autocomplete="jobs" autocomplete="off">
            </div>
            <div class="search-field search-field-border">
                <i class="bi bi-geo-alt"></i>
                <input type="text" name="location" placeholder="City or 'remote'" value="{{ $filters['location'] ?? '' }}">
            </div>
            <div class="search-field search-field-border d-none d-md-flex">
                <i class="bi bi-diagram-3"></i>
                <select name="categories[]" class="border-0 w-100 bg-transparent jp-hero-select" aria-label="Category">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ in_array((string) $cat->id, array_map('strval', (array)($filters['categories'] ?? []))) ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-light btn-lg jp-hero-btn"><i class="bi bi-search me-1"></i>Search</button>
        </form>

        {{-- Quick links --}}
        <div class="jp-quick-links">
            <a href="{{ route('jobs.remote') }}" class="jp-quick-link {{ request()->routeIs('jobs.remote') ? 'active' : '' }}"><i class="bi bi-house-laptop"></i> Remote</a>
            <a href="{{ route('jobs.fresher') }}" class="jp-quick-link {{ request()->routeIs('jobs.fresher') ? 'active' : '' }}"><i class="bi bi-rocket-takeoff"></i> Fresher</a>
            <a href="{{ route('jobs.internships') }}" class="jp-quick-link {{ request()->routeIs('jobs.internships') ? 'active' : '' }}"><i class="bi bi-mortarboard"></i> Internships</a>
            <a href="{{ route('jobs.featured') }}" class="jp-quick-link {{ request()->routeIs('jobs.featured') ? 'active' : '' }}"><i class="bi bi-star"></i> Featured</a>
            <a href="{{ route('jobs.high-salary') }}" class="jp-quick-link {{ request()->routeIs('jobs.high-salary') ? 'active' : '' }}"><i class="bi bi-cash-stack"></i> High salary</a>
        </div>
    </div>
</section>

{{-- ═══ CATEGORY PILL STRIP (Naukri-style, horizontally scrollable) ═══ --}}
@if(($pillCategories ?? collect())->count())
<div class="jp-pillbar">
    <div class="container">
        <div class="jp-pillbar-track">
            @foreach($pillCategories as $pc)
            <a href="{{ route('jobs.index', ['categories' => [$pc->id]]) }}"
               class="jp-pill {{ in_array((string) $pc->id, array_map('strval', (array)($filters['categories'] ?? []))) ? 'active' : '' }}">
                {{ $pc->name }} Jobs
                <span class="jp-pill-count">{{ $pc->jobs_count > 999 ? number_format($pc->jobs_count / 1000, 1) . 'K' : $pc->jobs_count }}</span>
            </a>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- ═══ STICKY MOBILE SEARCH ═══ --}}
<div class="jp-sticky-search d-lg-none">
    <form action="{{ route('jobs.index') }}" method="GET" class="jp-sticky-form jp-ajax-form" role="search">
        @foreach($filters as $k => $v)
            @continue(in_array($k, ['q', 'location', 'page'], true))
            @if(is_array($v))
                @foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
            @else
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endif
        @endforeach
        <div class="jp-sticky-field">
            <i class="bi bi-search"></i>
            <input type="text" name="q" placeholder="Job title, skill or company" value="{{ $filters['q'] ?? '' }}">
        </div>
        <button type="submit" class="btn btn-primary jp-sticky-btn" aria-label="Search jobs"><i class="bi bi-search"></i></button>
    </form>
</div>

{{-- ═══════════ RESULTS ═══════════ --}}
<section class="section jp-results">
    <div class="container">
        <div class="row g-4">
            {{-- ── Filter sidebar (desktop) ── --}}
            <div class="col-lg-3 d-none d-lg-block">
                <div class="filter-panel jp-filter-panel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0 fw-bold">All Filters</h6>
                        @if($activeFilterCount)
                            <a href="{{ route('jobs.index') }}" class="small text-link">Applied ({{ $activeFilterCount }})</a>
                        @else
                            <a href="{{ route('jobs.index') }}" class="small text-link">Clear all</a>
                        @endif
                    </div>
                    @include('website.jobs.partials.filters', ['formId' => 'filterForm'])
                </div>
            </div>

            {{-- ── Job list (center) ── --}}
            <div class="col-lg-6">
                {{-- Toolbar --}}
                <div class="jp-toolbar">
                    <div class="text-muted small">
                        @if($jobs->firstItem())
                            <span id="jobsCountText">{{ $jobs->firstItem() }} - {{ $jobs->lastItem() }} of {{ number_format($total) }}</span> Jobs
                        @else
                            <span id="jobsCountText">0</span> Jobs found
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-outline-primary btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#filtersOffcanvas">
                            <i class="bi bi-funnel me-1"></i>Filters
                            @if($activeFilterCount)<span class="badge bg-primary rounded-pill">{{ $activeFilterCount }}</span>@endif
                        </button>
                        <form method="GET" action="{{ route('jobs.index') }}" class="jp-sort-form jp-ajax-form d-flex align-items-center gap-1">
                            @foreach($filters as $k => $v)
                                @if($k === 'sort' || $k === 'page') @continue @endif
                                @if(is_array($v))
                                    @foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
                                @else
                                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                                @endif
                            @endforeach
                            <label class="small text-muted d-none d-sm-inline mb-0" for="jpSort">Sort</label>
                            <select name="sort" id="jpSort" class="form-select form-select-sm jp-sort-select" aria-label="Sort jobs">
                                <option value="relevance" {{ ($filters['sort'] ?? 'relevance') === 'relevance' ? 'selected' : '' }}>Most relevant</option>
                                <option value="latest" {{ ($filters['sort'] ?? '') === 'latest' ? 'selected' : '' }}>Newest first</option>
                                <option value="highest_salary" {{ ($filters['sort'] ?? '') === 'highest_salary' ? 'selected' : '' }}>Highest salary</option>
                                <option value="lowest_salary" {{ ($filters['sort'] ?? '') === 'lowest_salary' ? 'selected' : '' }}>Lowest salary</option>
                                <option value="popular" {{ ($filters['sort'] ?? '') === 'popular' ? 'selected' : '' }}>Most popular</option>
                            </select>
                        </form>
                    </div>
                </div>

                {{-- Results (server-rendered + AJAX-updated) --}}
                <div id="jobsContainer">
                    @include('website.jobs.partials.list')
                </div>

                <div class="mt-4 d-flex justify-content-center" id="jobsPagination">
                    {{ $jobs->links() }}
                </div>
            </div>

            {{-- ── Right rail (Naukri-style promo cards) ── --}}
            <div class="col-lg-3 d-none d-lg-block">
                <div class="jp-rail">
                    @if($featuredCompany ?? null)
                    <a href="{{ route('companies.show', $featuredCompany) }}" class="jp-rail-card jp-rail-company">
                        <div class="jp-rail-title">See jobs in featured<br>companies</div>
                        <div class="jp-rail-company-logo">
                            @if($featuredCompany->logo)
                                <img src="{{ asset('storage/'.$featuredCompany->logo) }}" alt="{{ $featuredCompany->name }} logo" loading="lazy">
                            @else
                                <span class="ini">{{ strtoupper(substr($featuredCompany->name, 0, 1)) }}</span>
                            @endif
                            <span class="jp-rail-company-name">{{ $featuredCompany->name }}</span>
                        </div>
                        <div class="jp-rail-meta">
                            @if(($featuredCompany->rating ?? 0) > 0)
                                <span><i class="bi bi-star-fill"></i> {{ number_format($featuredCompany->rating, 1) }}</span>
                            @endif
                            @if(($featuredCompany->jobs_count ?? 0) > 0)
                                <span>{{ $featuredCompany->jobs_count }} openings</span>
                            @endif
                            @if($featuredCompany->verification_status === 'verified')
                                <span class="text-success"><i class="bi bi-patch-check-fill"></i> Verified</span>
                            @endif
                        </div>
                    </a>
                    @endif

                    <div class="jp-rail-card jp-rail-pro">
                        <div class="jp-pro-badge"><i class="bi bi-lightning-charge-fill"></i> PRO</div>
                        <div class="jp-rail-title">Increase profile views<br>up to 3 times</div>
                        <p class="jp-rail-sub">Improve your profile visibility with a featured listing and faster recruiter reach.</p>
                        <a href="{{ route('pricing') }}" class="jp-pro-cta">Get Featured</a>
                    </div>

                    @guest
                    <div class="jp-rail-card jp-rail-register">
                        <div class="jp-rail-title small fw-bold">Make the most of your job search — register for free!</div>
                        <ul class="jp-rail-perks">
                            <li><i class="bi bi-check-circle-fill"></i> Personalised recommendations</li>
                            <li><i class="bi bi-check-circle-fill"></i> Real-time application updates</li>
                            <li><i class="bi bi-check-circle-fill"></i> Save jobs & apply faster</li>
                        </ul>
                        <a href="{{ route('register') }}" class="btn btn-primary btn-sm w-100 mt-2">Register now</a>
                    </div>
                    @endguest
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══ MOBILE FILTER OFFCANVAS ═══ --}}
<div class="offcanvas offcanvas-end jp-offcanvas" tabindex="-1" id="filtersOffcanvas" aria-labelledby="filtersOffcanvasLabel">
    <div class="offcanvas-header jp-offcanvas-header">
        <h6 class="offcanvas-title fw-bold" id="filtersOffcanvasLabel"><i class="bi bi-funnel me-2"></i>Filters</h6>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('jobs.index') }}" class="small text-link">Clear all</a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        @include('website.jobs.partials.filters', ['formId' => 'filterFormMobile', 'submitLabel' => 'Show Results'])
    </div>
</div>
@endsection

@push('styles')
<style>
/* ── Slim search bar (Naukri-style) ── */
.jp-searchbar {
    background: linear-gradient(120deg, #10113D 0%, #1B2A6B 55%, #2447F5 100%);
    padding: 1.1rem 0; position: relative; overflow: hidden;
}
.jp-searchbar .hero-search { max-width: 820px; margin: 0 auto; }
.jp-searchbar .search-field { background: #fff; }
.jp-quick-links { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: center; margin-top: .8rem; position: relative; z-index: 2; }
.jp-quick-link {
    display: inline-flex; align-items: center; gap: .4rem;
    background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22);
    color: #fff; font-size: .78rem; font-weight: 600; padding: .3rem .85rem; border-radius: 999px;
    transition: .2s; text-decoration: none;
}
.jp-quick-link:hover, .jp-quick-link.active { background: #fff; color: #2447F5; border-color: #fff; }

/* ── Category pill strip ── */
.jp-pillbar { background: #FFF3EF; border-bottom: 1px solid #FBE0D8; padding: .65rem 0; }
.jp-pillbar-track {
    display: flex; gap: .55rem; overflow-x: auto; scrollbar-width: none; padding-bottom: 2px;
}
.jp-pillbar-track::-webkit-scrollbar { display: none; }
.jp-pill {
    display: inline-flex; align-items: center; gap: .45rem; white-space: nowrap;
    background: #fff; border: 1px solid var(--border); color: var(--text-primary);
    font-size: .82rem; font-weight: 600; padding: .42rem .95rem; border-radius: 999px;
    text-decoration: none; transition: .18s; flex-shrink: 0;
}
.jp-pill:hover { border-color: var(--primary); color: var(--primary); box-shadow: var(--shadow-sm); }
.jp-pill.active { background: var(--primary); color: #fff; border-color: var(--primary); }
.jp-pill.active .jp-pill-count { color: rgba(255,255,255,.8); }
.jp-pill-count { color: var(--text-muted); font-weight: 500; font-size: .76rem; }

/* ── Facet counts + view more ── */
.jp-facet-count { color: var(--text-muted); font-size: .78rem; margin-left: auto; }
.filter-check { width: 100%; }
.jp-view-more { font-size: .78rem; font-weight: 600; }

/* ── Right rail cards ── */
.jp-rail { display: flex; flex-direction: column; gap: 1rem; position: sticky; top: 96px; }
.jp-rail-card {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 1.1rem; box-shadow: var(--shadow-sm); text-decoration: none; display: block;
}
a.jp-rail-card { color: inherit; transition: box-shadow .2s, transform .2s; }
a.jp-rail-card:hover { box-shadow: var(--shadow-lg); transform: translateY(-2px); color: inherit; }
.jp-rail-title { font-weight: 800; font-size: .95rem; line-height: 1.3; color: var(--text-primary); }
.jp-rail-company-logo {
    display: flex; align-items: center; gap: .6rem; margin-top: .9rem;
    background: #F6F7FB; border-radius: 10px; padding: .6rem .75rem;
}
.jp-rail-company-logo img { width: 44px; height: 44px; object-fit: contain; border-radius: 8px; }
.jp-rail-company-logo .ini {
    width: 44px; height: 44px; border-radius: 8px; display: flex; align-items: center; justify-content: center;
    background: var(--gradient); color: #fff; font-weight: 800; font-size: 1.1rem;
}
.jp-rail-company-name { font-weight: 700; font-size: .88rem; }
.jp-rail-meta { display: flex; flex-wrap: wrap; gap: .35rem .9rem; margin-top: .7rem; font-size: .78rem; color: var(--text-secondary); }
.jp-rail-meta i { color: #F59E0B; }
.jp-rail-meta .text-success i { color: var(--success); }

.jp-rail-pro { background: linear-gradient(135deg, #FFF7ED 0%, #FFF 60%); }
.jp-pro-badge {
    display: inline-flex; align-items: center; gap: .3rem;
    background: linear-gradient(90deg, #F97316, #EA580C); color: #fff;
    font-size: .72rem; font-weight: 800; letter-spacing: .08em;
    padding: .25rem .7rem; border-radius: 6px; margin-bottom: .6rem;
}
.jp-rail-sub { font-size: .8rem; color: var(--text-secondary); margin-top: .5rem; margin-bottom: .8rem; }
.jp-pro-cta {
    display: inline-block; color: var(--primary); font-weight: 700; font-size: .85rem; text-decoration: none;
}
.jp-pro-cta:hover { color: var(--primary-dark, #1B3BDB); }
.jp-rail-perks { list-style: none; padding: 0; margin: .6rem 0 0; }
.jp-rail-perks li { display: flex; align-items: center; gap: .5rem; font-size: .82rem; color: var(--text-secondary); padding: .22rem 0; }
.jp-rail-perks i { color: var(--success); }

/* ── Hero ── */
.jp-hero { position: relative; overflow: hidden; }
.jp-hero-badge {
    display: inline-flex; align-items: center; gap: .4rem;
    background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25);
    color: #fff; font-size: .8rem; font-weight: 600; padding: .35rem .9rem;
    border-radius: 999px; margin-bottom: 1rem; backdrop-filter: blur(4px);
}
.jp-hero-grad {
    background: linear-gradient(90deg, #B9A8FF, #7DD3FC);
    -webkit-background-clip: text; background-clip: text; color: transparent;
}
.jp-hero .hero-search { max-width: 780px; }
.jp-hero .search-field { background: #fff; }
.jp-hero-select { color: var(--text-primary); font-size: .92rem; }
.jp-hero-btn { background: #10113D; border-color: #10113D; }
.jp-hero-btn:hover { background: #2447F5; border-color: #2447F5; }
.jp-quick-links { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: center; margin-top: 1.1rem; position: relative; z-index: 2; }
.jp-quick-link {
    display: inline-flex; align-items: center; gap: .4rem;
    background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22);
    color: #fff; font-size: .82rem; font-weight: 600; padding: .4rem .95rem; border-radius: 999px;
    transition: .2s; text-decoration: none;
}
.jp-quick-link:hover, .jp-quick-link.active { background: #fff; color: #2447F5; border-color: #fff; }

/* ── Sticky mobile search ── */
.jp-sticky-search {
    position: sticky; top: 76px; z-index: 1020;
    background: #fff; border-bottom: 1px solid var(--border);
    padding: .55rem .75rem; box-shadow: var(--shadow-sm);
}
.jp-sticky-form { display: flex; gap: .5rem; max-width: 720px; margin: 0 auto; }
.jp-sticky-field {
    flex: 1; display: flex; align-items: center; gap: .5rem;
    background: var(--page-bg); border: 1px solid var(--border); border-radius: 10px; padding: 0 .8rem;
}
.jp-sticky-field i { color: var(--primary); }
.jp-sticky-field input { border: none; outline: none; background: transparent; width: 100%; font-size: .9rem; padding: .55rem 0; }
.jp-sticky-btn { border-radius: 10px; padding: .55rem .9rem; }

/* ── Results toolbar ── */
.jp-results { padding-top: 1.4rem; }
.jp-toolbar {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: .7rem 1rem; margin-bottom: 1rem; box-shadow: var(--shadow-sm);
}
.jp-sort-select { width: auto; min-width: 150px; }

/* ── Filter panel & collapsible groups ── */
.jp-filter-panel {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 1.1rem; box-shadow: var(--shadow-sm);
    max-height: calc(100vh - 120px); overflow-y: auto;
}
.jp-filter-group { border-bottom: 1px solid #F1F2F9; }
.jp-filter-group:last-of-type { border-bottom: none; }
.jp-filter-toggle {
    width: 100%; display: flex; align-items: center; justify-content: space-between;
    background: none; border: none; padding: .8rem .1rem; font-size: .85rem; font-weight: 700;
    color: var(--text-primary); text-transform: uppercase; letter-spacing: .04em;
}
.jp-filter-toggle:hover { color: var(--primary); }
.jp-filter-chevron { font-size: .75rem; color: var(--text-secondary); transition: transform .25s; }
.jp-filter-toggle[aria-expanded="true"] .jp-filter-chevron { transform: rotate(180deg); }
.jp-filter-count {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 20px; height: 20px; padding: 0 .35rem; margin-left: .4rem;
    background: var(--gradient); color: #fff; font-size: .68rem; border-radius: 999px;
}
.jp-filter-body { padding: .2rem .1rem .9rem; }
.jp-filter-static { padding: .4rem .1rem .9rem; }
.filter-check { display: flex; align-items: center; gap: .5rem; font-size: .88rem; padding: .28rem 0; cursor: pointer; }
.filter-check input { accent-color: var(--primary); width: 16px; height: 16px; }

/* ── Active filter chips ── */
.jp-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem; }
.jp-chip {
    display: inline-flex; align-items: center; gap: .35rem;
    background: #EEEAFE; color: #2447F5; border: 1px solid #D9D2FB;
    font-size: .8rem; font-weight: 600; padding: .35rem .75rem; border-radius: 999px;
    text-decoration: none; transition: .2s;
}
.jp-chip:hover { background: #2447F5; color: #fff; border-color: #2447F5; }
.jp-chip i { font-size: .75rem; }
.jp-chip-clear { background: #fff; color: #64748B; border-color: var(--border); }
.jp-chip-clear:hover { background: var(--danger); color: #fff; border-color: var(--danger); }

/* ── Card tweaks ── */
.jp-badge-type { color: var(--primary); font-weight: 600; }
.jp-salary-hidden { color: var(--text-secondary); font-style: italic; }
.jp-card-cta { white-space: nowrap; }
#jobsContainer.jp-loading { opacity: .45; transition: opacity .2s; pointer-events: none; }

/* ── Offcanvas polish ── */
.jp-offcanvas { width: 360px; max-width: 90vw; }
.jp-offcanvas-header { border-bottom: 1px solid var(--border); }
.jp-offcanvas .offcanvas-body { padding-top: .75rem; }
.jp-offcanvas .jp-filter-panel { position: static; max-height: none; box-shadow: none; border: none; padding: 0; background: transparent; }

@media (max-width: 991.98px) {
    .jp-results { padding-top: .25rem; }
    .job-card-v2-body { gap: .75rem; }
    .job-card-v2-logo { width: 46px; height: 46px; }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var container = document.getElementById('jobsContainer');
    var pag = document.getElementById('jobsPagination');
    var countEl = document.getElementById('jobsCountText');
    if (!container) return;

    function applyUrl(url) {
        container.classList.add('jp-loading');
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error('bad'); return r.json(); })
            .then(function (d) {
                if (d && d.data) {
                    container.innerHTML = d.data.html;
                    if (pag && d.data.pagination !== undefined) pag.innerHTML = d.data.pagination;
                    if (countEl && d.data.total !== undefined) countEl.textContent = Number(d.data.total).toLocaleString();
                    history.pushState({ jpJobs: true }, '', url);
                    container.querySelectorAll('.save-btn:not([data-jp-bound])').forEach(bindSave);
                    window.scrollTo({ top: container.offsetTop - 120, behavior: 'smooth' });
                }
            })
            .catch(function () { window.location.href = url; })
            .finally(function () { container.classList.remove('jp-loading'); });
    }

    function buildUrl(form) {
        var p = new URLSearchParams(new FormData(form));
        p.delete('page');
        var qs = p.toString();
        return form.action.split('?')[0] + (qs ? '?' + qs : '');
    }

    // Filter / search / sort forms → AJAX
    document.querySelectorAll('form.jp-ajax-form').forEach(function (form) {
        form.addEventListener('submit', function (e) { e.preventDefault(); applyUrl(buildUrl(form)); });
        form.addEventListener('change', function (e) {
            if (e.target.matches('input[type="checkbox"], input[type="radio"], select')) {
                applyUrl(buildUrl(form));
            }
        });
    });

    // Pagination links → AJAX
    if (pag) {
        pag.addEventListener('click', function (e) {
            var a = e.target.closest('a[href]');
            if (!a) return;
            e.preventDefault();
            applyUrl(a.href);
        });
    }

    // Browser back/forward
    window.addEventListener('popstate', function () { applyUrl(location.href); });

    // ── Save buttons inside AJAX-injected cards ──
    // app.js binds .save-btn once at DOMContentLoaded; buttons injected by
    // AJAX lack that binding, so attach an equivalent handler to new ones.
    container.querySelectorAll('.save-btn').forEach(function (b) { b.dataset.jpBound = 'app'; });

    function bindSave(btn) {
        if (btn.dataset.jpBound) return;
        btn.dataset.jpBound = 'local';
        btn.addEventListener('click', async function () {
            var saved = btn.dataset.saved === 'true';
            var url = saved ? btn.dataset.unsaveUrl : btn.dataset.saveUrl;
            var icon = btn.querySelector('i');
            btn.disabled = true;
            try {
                await App.fetch(url, { method: saved ? 'DELETE' : 'POST' });
                btn.dataset.saved = saved ? 'false' : 'true';
                if (icon) {
                    icon.className = saved ? 'bi bi-bookmark' : 'bi bi-bookmark-fill';
                    icon.style.color = saved ? '' : '#7138E8';
                }
                App.toast(saved ? 'Removed from saved jobs' : 'Job saved', 'success');
            } catch (err) {
                App.toast(err.message || 'Could not update saved jobs', 'error');
            } finally {
                btn.disabled = false;
            }
        });
    }

});
</script>
@endpush
