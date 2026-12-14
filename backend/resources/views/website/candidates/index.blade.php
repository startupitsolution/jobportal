@extends('layouts.website')
@section('title', 'Candidate Directory')
@section('meta_description', 'Browse public candidate profiles on ' . config('app.name') . ' — skills, experience and backgrounds of job seekers.')

@php
    $selectedSkills = array_map('intval', (array) request('skills', []));
    $hasFilters = request()->hasAny(['q', 'skills', 'location']);
@endphp

@section('content')
<section class="nk-cand-page">
    <div class="container">

        <h1 class="nk-cand-title">Candidate Directory</h1>
        <p class="nk-cand-sub">Discover talented professionals — profiles shared publicly by candidates.</p>
        <p class="nk-cand-count">Showing {{ number_format($profiles->total()) }} candidates</p>

        {{-- Mobile filter toggle --}}
        <button class="nk-cand-filter-toggle d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#candFilters" aria-expanded="false">
            <i class="bi bi-funnel"></i> All Filters
            @if($hasFilters)<span class="badge bg-primary ms-1">Active</span>@endif
        </button>

        <div class="nk-cand-layout">
            {{-- ═══ SIDEBAR FILTERS ═══ --}}
            <aside class="collapse d-lg-block nk-cand-filters" id="candFilters">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 fw-bold">All Filters</h6>
                    @if($hasFilters)<a href="{{ route('candidates.index') }}" class="small text-decoration-none">Clear all</a>@endif
                </div>

                <form action="{{ route('candidates.index') }}" method="GET" id="candFilterForm">
                    <div class="fg">
                        <div class="fg-title">Name / Headline</div>
                        <div class="fg-search">
                            <i class="bi bi-search"></i>
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search candidate" value="{{ request('q') }}">
                        </div>
                    </div>

                    <div class="fg">
                        <div class="fg-title">Location</div>
                        <div class="fg-search">
                            <i class="bi bi-geo-alt"></i>
                            <input type="text" name="location" class="form-control form-control-sm" placeholder="Search location" value="{{ request('location') }}">
                        </div>
                    </div>

                    <div class="fg">
                        <div class="fg-title">Skills</div>
                        <div class="fg-skill-list">
                            @foreach($skills as $skill)
                            <label class="fg-item">
                                <input type="checkbox" name="skills[]" value="{{ $skill->id }}"
                                    {{ in_array($skill->id, $selectedSkills) ? 'checked' : '' }}>
                                <span>{{ $skill->name }}</span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">Apply filters</button>
                        @if($hasFilters)
                        <a href="{{ route('candidates.index') }}" class="btn btn-outline-secondary btn-sm">Clear filters</a>
                        @endif
                    </div>
                </form>
                <p class="text-muted mt-3 mb-0" style="font-size:.75rem">Only candidates who chose public visibility are listed.</p>
            </aside>

            {{-- ═══ RESULTS ═══ --}}
            <div class="nk-cand-results">
                <div class="nk-cand-list">
                    @forelse($profiles as $p)
                    @php
                        $exp = $p->total_experience_years
                            ? rtrim(rtrim(number_format((float) $p->total_experience_years, 1), '0'), '.')
                            : null;
                        $profileUrl = auth()->check()
                            ? (auth()->user()->isEmployer() ? route('employer.candidates.show', $p->user) : null)
                            : route('login');
                    @endphp
                    <div class="nk-cand-row">
                        <a href="{{ $profileUrl ?? '#' }}" class="nk-cand-link {{ !$profileUrl ? 'pe-none' : '' }}">
                            <div class="c-avatar">
                                @if($p->user?->avatar)
                                    <img src="{{ asset('storage/'.$p->user->avatar) }}" alt="{{ $p->user->name }}" loading="lazy">
                                @else
                                    <span class="c-initial" style="background: {{ \App\Support\CardArt::bg($p->headline ?? $p->user?->name) }}">{{ strtoupper(substr($p->user?->name ?? '?', 0, 1)) }}</span>
                                @endif
                            </div>
                            <div class="c-main">
                                <div class="c-name">
                                    {{ $p->user?->name }}
                                    @if($p->open_to_work)<span class="c-otw"><i class="bi bi-lightning-charge"></i> Open to work</span>@endif
                                </div>
                                <div class="c-headline">{{ $p->headline ?: 'Professional' }}</div>
                                <div class="c-tags">
                                    @if($p->current_location)<span><i class="bi bi-geo-alt"></i> {{ $p->current_location }}</span>@endif
                                    @if($exp)<span><i class="bi bi-briefcase"></i> {{ $exp }}y exp</span>@endif
                                </div>
                                @if($p->skills->count())
                                <div class="c-skills">
                                    @foreach($p->skills->take(4) as $s)<span class="skill-chip sm">{{ $s->name }}</span>@endforeach
                                    @if($p->skills->count() > 4)<span class="skill-chip sm">+{{ $p->skills->count() - 4 }}</span>@endif
                                </div>
                                @endif
                            </div>
                            <i class="bi bi-chevron-right c-arrow"></i>
                        </a>
                        @if(!$profileUrl)
                        <div class="c-lock"><i class="bi bi-lock"></i> Employer access only</div>
                        @endif
                    </div>
                    @empty
                    <div class="empty-state">
                        <i class="bi bi-people display-4 text-muted"></i>
                        <h5 class="mt-3">No candidates found</h5>
                        <p class="text-muted">Try different keywords or clear your filters.</p>
                        <a href="{{ route('candidates.index') }}" class="btn btn-outline-primary">Clear filters</a>
                    </div>
                    @endforelse
                </div>

                <div class="mt-4 d-flex justify-content-center">{{ $profiles->links() }}</div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('styles')
<style>
.nk-cand-page { padding: 1.6rem 0 3rem; }
.nk-cand-title { font-size: 1.4rem; font-weight: 800; color: #101828; margin-bottom: .25rem; }
.nk-cand-sub { font-size: .9rem; color: #667085; margin-bottom: 1.2rem; }
.nk-cand-count { font-size: .85rem; color: #667085; margin-bottom: .9rem; }
.nk-cand-filter-toggle {
    display: inline-flex; align-items: center; gap: .45rem; margin-bottom: .9rem;
    background: #fff; border: 1px solid var(--border); border-radius: 9px;
    padding: .5rem 1rem; font-size: .85rem; font-weight: 700; color: #344054;
}

/* Layout: sidebar + results */
.nk-cand-layout { display: grid; grid-template-columns: 265px 1fr; gap: 1.3rem; align-items: start; }
.nk-cand-filters {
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
.fg-search { position: relative; }
.fg-search i { position: absolute; left: .6rem; top: 50%; transform: translateY(-50%); color: #98A2B3; font-size: .8rem; }
.fg-search input { padding-left: 1.8rem; font-size: .84rem; }
.fg-skill-list { max-height: 45vh; overflow-y: auto; padding-right: .35rem; }

/* Candidate rows — 2 columns like Naukri */
.nk-cand-list { display: grid; grid-template-columns: 1fr 1fr; gap: .9rem; }
@media (max-width: 575.98px) { .nk-cand-list { grid-template-columns: 1fr; } }
.nk-cand-row { position: relative; }
.nk-cand-link {
    display: flex; align-items: center; gap: .9rem;
    background: #fff; border: 1px solid #E8EAF0; border-radius: 14px;
    padding: .9rem 1.1rem; text-decoration: none; color: inherit;
    transition: border-color .15s, box-shadow .2s; height: 100%;
}
.nk-cand-link:hover { border-color: var(--primary); box-shadow: 0 6px 20px rgba(36,71,245,.1); }
.c-avatar {
    width: 56px; height: 56px; border-radius: 50%; flex-shrink: 0;
    background: #F8F9FC; border: 1px solid #F0F1F7; overflow: hidden;
    display: flex; align-items: center; justify-content: center;
}
.c-avatar img { width: 100%; height: 100%; object-fit: cover; }
.c-initial {
    width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 800; font-size: 1.25rem;
}
.c-main { flex: 1; min-width: 0; }
.c-name {
    font-weight: 700; font-size: .95rem; color: #101828;
    display: flex; align-items: center; gap: .45rem; flex-wrap: wrap;
}
.c-otw {
    font-size: .68rem; font-weight: 700; padding: .14rem .5rem; border-radius: 20px;
    background: rgba(34,197,94,.12); color: #15803D; display: inline-flex; align-items: center; gap: .2rem;
}
.c-headline { font-size: .83rem; color: #475467; margin-top: .15rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.c-tags { display: flex; flex-wrap: wrap; gap: .25rem .9rem; margin-top: .3rem; }
.c-tags span { font-size: .76rem; color: #667085; white-space: nowrap; }
.c-skills { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .45rem; }
.c-arrow { color: #98A2B3; flex-shrink: 0; }
.nk-cand-link:hover .c-arrow { color: var(--primary); }
.c-lock {
    font-size: .68rem; color: #98A2B3; text-align: right; padding: .15rem .4rem;
    display: inline-flex; align-items: center; gap: .25rem;
}
.nk-cand-row .c-lock { position: absolute; bottom: .4rem; right: 2.1rem; }

@media (max-width: 991.98px) {
    .nk-cand-layout { grid-template-columns: 1fr; }
    .nk-cand-filters { position: static; max-height: none; }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Debounced auto-submit for skill checkboxes (multi-select friendly)
    var timer = null;
    document.querySelectorAll('#candFilterForm input[type="checkbox"]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { cb.closest('form').submit(); }, 600);
        });
    });
});
</script>
@endpush
