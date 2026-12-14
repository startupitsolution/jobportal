@extends('layouts.dashboard')
@section('title', 'Find Candidates')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Find Candidates')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Find Candidates</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Find Candidates</h4>
        <p class="text-muted mb-0">
            @if($remaining !== null)
                <i class="bi bi-gem me-1 text-primary"></i>{{ $remaining }} profile{{ $remaining === 1 ? '' : 's' }} remaining this period
            @else
                <i class="bi bi-gem me-1 text-primary"></i>Unlimited profile views on your plan
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employer.talent-pools.index') }}" class="btn btn-outline-secondary"><i class="bi bi-collection me-1"></i>Talent Pools</a>
        <a href="{{ route('employer.saved-candidates.index') }}" class="btn btn-outline-primary"><i class="bi bi-bookmark-heart me-1"></i>Saved Candidates</a>
    </div>
</div>

{{-- Search / filter form --}}
<div class="card mb-3"><div class="card-body">
    <form method="GET" action="{{ route('employer.candidates.index') }}">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small text-muted">Keywords</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Name, headline or skill" value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Location</label>
                <input type="text" name="location" class="form-control" placeholder="City or state" value="{{ request('location') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Min Exp (yrs)</label>
                <input type="number" name="min_experience" class="form-control" min="0" placeholder="e.g. 2" value="{{ request('min_experience') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Max Exp (yrs)</label>
                <input type="number" name="max_experience" class="form-control" min="0" placeholder="e.g. 10" value="{{ request('max_experience') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Skills</label>
                <select name="skills[]" class="form-select" multiple size="4">
                    @foreach($skills as $skill)
                    <option value="{{ $skill->id }}" @selected(in_array($skill->id, (array) request('skills')))>{{ $skill->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">Hold Ctrl/Cmd to select multiple.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Work Mode</label>
                <select name="work_mode" class="form-select">
                    <option value="">Any</option>
                    <option value="remote" @selected(request('work_mode') === 'remote')>Remote</option>
                    <option value="hybrid" @selected(request('work_mode') === 'hybrid')>Hybrid</option>
                    <option value="onsite" @selected(request('work_mode') === 'onsite')>On-site</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Notice Period</label>
                <select name="notice_period" class="form-select">
                    <option value="">Any</option>
                    @foreach(['immediate' => 'Immediate', '15_days' => '15 Days', '30_days' => '30 Days', '60_days' => '60 Days', '90_days' => '90 Days'] as $val => $label)
                    <option value="{{ $val }}" @selected(request('notice_period') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('employer.candidates.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </div>
    </form>
</div></div>

{{-- Active filter chips --}}
@php $activeFilters = collect(request()->except(['page']))->filter(fn ($v) => $v !== null && $v !== '' && $v !== []); @endphp
@if($activeFilters->isNotEmpty())
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach($activeFilters as $key => $value)
    <span class="active-filter-chip">
        {{ str_replace('_',' ', $key) }}: {{ is_array($value) ? count($value).' selected' : $value }}
        <a href="{{ route('employer.candidates.index', request()->except([$key, 'page'])) }}"><i class="bi bi-x"></i></a>
    </span>
    @endforeach
    <a href="{{ route('employer.candidates.index') }}" class="small text-muted align-self-center">Clear all</a>
</div>
@endif

{{-- Results --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0 text-muted">{{ $profiles->total() }} candidate{{ $profiles->total() === 1 ? '' : 's' }} found</h6>
</div>

<div class="row g-3">
    @forelse($profiles as $profile)
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 candidate-card">
            <div class="card-body">
                <div class="d-flex gap-3 mb-3">
                    <a href="{{ route('employer.candidates.show', $profile->user) }}" class="text-decoration-none">
                        <div class="candidate-avatar">
                            @if($profile->user?->avatar)
                                <img src="{{ asset('storage/'.$profile->user->avatar) }}" alt="">
                            @else
                                {{ strtoupper(substr($profile->user?->name ?? '?', 0, 1)) }}
                            @endif
                        </div>
                    </a>
                    <div class="flex-grow-1 min-w-0">
                        <a href="{{ route('employer.candidates.show', $profile->user) }}" class="fw-semibold text-decoration-none text-dark d-block text-truncate">
                            {{ $profile->user?->name }}
                        </a>
                        <div class="text-muted small text-truncate">{{ $profile->headline ?? 'Professional' }}</div>
                        <div class="text-muted xsmall"><i class="bi bi-geo-alt"></i> {{ $profile->current_location ?? 'Location not set' }}</div>
                    </div>
                    @if($profile->open_to_work)<span class="badge badge-soft-success align-self-start"><i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>Open to work</span>@endif
                </div>

                <div class="d-flex flex-wrap gap-2 small text-muted mb-3">
                    @if($profile->total_experience_years)<span><i class="bi bi-briefcase me-1"></i>{{ $profile->total_experience_years }} yrs</span>@endif
                    @if($profile->preferred_work_mode)<span><i class="bi bi-laptop me-1"></i>{{ ucfirst($profile->preferred_work_mode) }}</span>@endif
                    @if($profile->notice_period)<span><i class="bi bi-clock me-1"></i>{{ str_replace('_',' ',$profile->notice_period) }}</span>@endif
                </div>

                <div class="d-flex flex-wrap gap-1 mb-3">
                    @foreach($profile->skills->take(5) as $skill)
                    <span class="skill-chip sm">{{ $skill->name }}</span>
                    @endforeach
                    @if($profile->skills->count() > 5)<span class="small text-muted">+{{ $profile->skills->count() - 5 }} more</span>@endif
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('employer.candidates.show', $profile->user) }}" class="btn btn-outline-primary btn-sm flex-grow-1">View Profile</a>
                    <button type="button" class="btn btn-outline-secondary btn-sm save-candidate" data-url="{{ route('employer.candidates.save', $profile->user) }}" data-unsave-url="{{ route('employer.candidates.unsave', $profile->user) }}" title="Save candidate"><i class="bi bi-bookmark"></i></button>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card"><div class="card-body">
            <div class="empty-state py-5">
                <i class="bi bi-search"></i>
                <h6 class="fw-700">No candidates found</h6>
                <p class="text-muted small">Try adjusting your filters or search keywords.</p>
                <a href="{{ route('employer.candidates.index') }}" class="btn btn-outline-primary btn-sm">Clear filters</a>
            </div>
        </div></div>
    </div>
    @endforelse
</div>

<div class="mt-4 d-flex justify-content-center">{{ $profiles->links() }}</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.save-candidate').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const icon = btn.querySelector('i');
        const isSaved = icon.classList.contains('bi-bookmark-fill');
        const url = isSaved ? btn.dataset.unsaveUrl : btn.dataset.url;
        const body = isSaved ? new URLSearchParams({ _method: 'DELETE' }) : new URLSearchParams();
        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: body
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (data.success) {
                if (isSaved) {
                    icon.classList.remove('bi-bookmark-fill'); icon.classList.add('bi-bookmark');
                    btn.classList.remove('btn-primary'); btn.classList.add('btn-outline-secondary');
                } else {
                    icon.classList.remove('bi-bookmark'); icon.classList.add('bi-bookmark-fill');
                    btn.classList.remove('btn-outline-secondary'); btn.classList.add('btn-primary');
                }
                btn.title = isSaved ? 'Save candidate' : 'Saved — click to remove';
            }
        }).catch(function () { alert('Could not update saved candidate.'); });
    });
});
</script>
@endpush
