@extends('layouts.website')
@section('title', 'Companies')
@section('meta_description', 'Explore ' . number_format($companies->total()) . ' companies hiring on ' . config('app.name') . ' — verified employers across industries.')

@php
    $companySizes = ['1-10', '11-50', '51-200', '201-500', '500+'];
    $hasFilters = request()->hasAny(['q', 'industry', 'size', 'verified', 'location']);
@endphp

@section('content')
<section class="nk-co-page">
    <div class="container">

        {{-- ═══ TOP COMPANIES HIRING NOW (industry chips) ═══ --}}
        @if(($topIndustries ?? collect())->count())
        <h2 class="nk-co-chips-title">Top companies hiring now</h2>
        <div class="nk-co-chips" id="coChips">
            @foreach($topIndustries as $ind)
            <a href="{{ route('companies.index', ['industry' => $ind->id]) }}"
               class="nk-co-chip {{ (string) request('industry') === (string) $ind->id ? 'active' : '' }}">
                <span class="nm">{{ $ind->name }}</span>
                <span class="ct">{{ number_format($ind->companies_count) }} companies <i class="bi bi-chevron-right"></i></span>
            </a>
            @endforeach
        </div>
        @endif

        <p class="nk-co-count">Showing {{ number_format($companies->total()) }} companies</p>

        {{-- Mobile filter toggle --}}
        <button class="nk-co-filter-toggle d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#coFilters" aria-expanded="false">
            <i class="bi bi-funnel"></i> All Filters
            @if($hasFilters)<span class="badge bg-primary ms-1">Active</span>@endif
        </button>

        <div class="nk-co-layout">
            {{-- ═══ SIDEBAR FILTERS ═══ --}}
            <aside class="collapse d-lg-block nk-co-filters" id="coFilters">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 fw-bold">All Filters</h6>
                    @if($hasFilters)<a href="{{ route('companies.index') }}" class="small text-decoration-none">Clear all</a>@endif
                </div>

                <form action="{{ route('companies.index') }}" method="GET">
                    <div class="fg">
                        <div class="fg-title">Company name</div>
                        <div class="fg-search">
                            <i class="bi bi-search"></i>
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search company" value="{{ request('q') }}">
                        </div>
                    </div>

                    <div class="fg">
                        <div class="fg-title">Industry</div>
                        <label class="fg-item">
                            <input type="radio" name="industry" value="" {{ !request('industry') ? 'checked' : '' }}>
                            <span>All industries</span>
                        </label>
                        @foreach($industries as $ind)
                        <label class="fg-item">
                            <input type="radio" name="industry" value="{{ $ind->id }}"
                                   {{ (string) request('industry') === (string) $ind->id || request('industry') === $ind->slug ? 'checked' : '' }}>
                            <span>{{ $ind->name }} <em class="cnt">({{ number_format($ind->companies_count ?? 0) }})</em></span>
                        </label>
                        @endforeach
                    </div>

                    <div class="fg">
                        <div class="fg-title">Location</div>
                        <div class="fg-search">
                            <i class="bi bi-geo-alt"></i>
                            <input type="text" name="location" class="form-control form-control-sm" placeholder="Search location" value="{{ request('location') }}">
                        </div>
                    </div>

                    <div class="fg">
                        <div class="fg-title">Company size</div>
                        <label class="fg-item">
                            <input type="radio" name="size" value="" {{ !request('size') ? 'checked' : '' }}>
                            <span>Any size</span>
                        </label>
                        @foreach($companySizes as $size)
                        <label class="fg-item">
                            <input type="radio" name="size" value="{{ $size }}" {{ request('size') === $size ? 'checked' : '' }}>
                            <span>{{ $size }} employees</span>
                        </label>
                        @endforeach
                    </div>

                    <div class="fg">
                        <label class="fg-item">
                            <input type="checkbox" name="verified" value="1" {{ request()->boolean('verified') ? 'checked' : '' }}>
                            <span><i class="bi bi-patch-check-fill text-primary me-1"></i>Verified only</span>
                        </label>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">Apply filters</button>
                        @if($hasFilters)
                        <a href="{{ route('companies.index') }}" class="btn btn-outline-secondary btn-sm">Clear filters</a>
                        @endif
                    </div>
                </form>
            </aside>

            {{-- ═══ RESULTS ═══ --}}
            <div class="nk-co-results">
                <div class="nk-co-list">
                    @forelse($companies as $company)
                    @php
                        $hasRating = ($company->reviews_count ?? 0) > 0 && (float) $company->rating > 0;
                    @endphp
                    <a href="{{ route('companies.show', $company) }}" class="nk-co-row">
                        <div class="co-logo">
                            @if($company->logo)
                                <img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }} logo" loading="lazy">
                            @else
                                <span class="co-initial" style="background: {{ \App\Support\CardArt::bg($company->name) }}">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                            @endif
                        </div>
                        <div class="co-main">
                            <div class="co-name">
                                {{ $company->name }}
                                @if($company->verification_status === 'verified')<i class="bi bi-patch-check-fill" title="Verified"></i>@endif
                            </div>
                            @if($hasRating)
                            <div class="co-rating"><i class="bi bi-star-fill"></i> {{ number_format((float) $company->rating, 1) }} <span>· {{ number_format($company->reviews_count) }} reviews</span></div>
                            @endif
                            <div class="co-tags">
                                @if($company->industry?->name)<span>{{ $company->industry->name }}</span>@endif
                                @if($company->company_size)<span>{{ $company->company_size }} employees</span>@endif
                                @if($company->headquarters)<span>{{ $company->headquarters }}</span>@endif
                                <span>{{ $company->jobs_count }} open job{{ $company->jobs_count === 1 ? '' : 's' }}</span>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right co-arrow"></i>
                    </a>
                    @empty
                    <div class="empty-state">
                        <i class="bi bi-building display-4 text-muted"></i>
                        <h5 class="mt-3">No companies found</h5>
                        <p class="text-muted">Try a different search or clear your filters.</p>
                        <a href="{{ route('companies.index') }}" class="btn btn-outline-primary">Clear filters</a>
                    </div>
                    @endforelse
                </div>

                <div class="mt-4 d-flex justify-content-center">{{ $companies->links() }}</div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('styles')
<style>
.nk-co-page { padding: 1.6rem 0 3rem; }
.nk-co-chips-title { font-size: 1.15rem; font-weight: 800; color: #101828; margin-bottom: .9rem; }
.nk-co-chips {
    display: flex; gap: .8rem; overflow-x: auto; padding-bottom: .6rem;
    scrollbar-width: none; margin-bottom: 1.4rem;
}
.nk-co-chips::-webkit-scrollbar { display: none; }
.nk-co-chip {
    flex: 0 0 auto; min-width: 190px; background: #fff; border: 1px solid #E8EAF0;
    border-radius: 14px; padding: .8rem 1.1rem; text-decoration: none;
    display: flex; flex-direction: column; gap: .15rem; transition: .15s;
}
.nk-co-chip:hover, .nk-co-chip.active { border-color: var(--primary); box-shadow: 0 6px 18px rgba(36,71,245,.12); }
.nk-co-chip .nm { font-weight: 700; font-size: .92rem; color: #101828; }
.nk-co-chip .ct { font-size: .78rem; color: var(--primary); font-weight: 600; }
.nk-co-count { font-size: .85rem; color: #667085; margin-bottom: .9rem; }
.nk-co-filter-toggle {
    display: inline-flex; align-items: center; gap: .45rem; margin-bottom: .9rem;
    background: #fff; border: 1px solid var(--border); border-radius: 9px;
    padding: .5rem 1rem; font-size: .85rem; font-weight: 700; color: #344054;
}

/* Layout: sidebar + results */
.nk-co-layout { display: grid; grid-template-columns: 265px 1fr; gap: 1.3rem; align-items: start; }
.nk-co-filters {
    background: #fff; border: 1px solid #E8EAF0; border-radius: 14px;
    padding: 1rem 1.1rem; position: sticky; top: 92px;
    max-height: calc(100vh - 110px); overflow-y: auto;
}
.fg { padding-bottom: 1rem; margin-bottom: 1rem; border-bottom: 1px solid #F0F1F7; }
.fg:last-of-type { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
.fg-title { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; font-weight: 700; color: #667085; margin-bottom: .55rem; }
.fg-item {
    display: flex; align-items: center; gap: .55rem; font-size: .85rem;
    color: #344054; padding: .26rem 0; cursor: pointer; margin: 0;
}
.fg-item input { accent-color: var(--primary); width: 15px; height: 15px; flex-shrink: 0; }
.fg-item .cnt { color: #98A2B3; font-style: normal; font-size: .78rem; }
.fg-search { position: relative; }
.fg-search i { position: absolute; left: .6rem; top: 50%; transform: translateY(-50%); color: #98A2B3; font-size: .8rem; }
.fg-search input { padding-left: 1.8rem; font-size: .84rem; }

/* Company rows — 2 columns like Naukri */
.nk-co-list { display: grid; grid-template-columns: 1fr 1fr; gap: .9rem; }
@media (max-width: 575.98px) { .nk-co-list { grid-template-columns: 1fr; } }
.nk-co-row {
    display: flex; align-items: center; gap: .9rem;
    background: #fff; border: 1px solid #E8EAF0; border-radius: 14px;
    padding: .9rem 1.1rem; text-decoration: none; color: inherit;
    transition: border-color .15s, box-shadow .2s;
}
.nk-co-row:hover { border-color: var(--primary); box-shadow: 0 6px 20px rgba(36,71,245,.1); }
.co-logo {
    width: 56px; height: 56px; border-radius: 12px; flex-shrink: 0;
    background: #F8F9FC; border: 1px solid #F0F1F7;
    display: flex; align-items: center; justify-content: center; overflow: hidden;
}
.co-logo img { max-width: 82%; max-height: 82%; object-fit: contain; }
.co-initial {
    width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 800; font-size: 1.25rem;
}
.co-main { flex: 1; min-width: 0; }
.co-name {
    font-weight: 700; font-size: .95rem; color: #101828;
    display: flex; align-items: center; gap: .3rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.co-name i { color: var(--primary); font-size: .85rem; flex-shrink: 0; }
.co-rating { font-size: .8rem; font-weight: 700; color: #B45309; margin-top: .15rem; }
.co-rating span { color: #98A2B3; font-weight: 600; }
.co-tags { display: flex; flex-wrap: wrap; gap: .3rem .9rem; margin-top: .35rem; }
.co-tags span { font-size: .76rem; color: #667085; white-space: nowrap; }
.co-arrow { color: #98A2B3; flex-shrink: 0; }
.nk-co-row:hover .co-arrow { color: var(--primary); }

@media (max-width: 991.98px) {
    .nk-co-layout { grid-template-columns: 1fr; }
    .nk-co-filters { position: static; max-height: none; }
}
</style>
@endpush
