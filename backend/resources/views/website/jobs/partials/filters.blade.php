{{-- Reusable job filters.
     Expects: $filters (array), $categories, $jobTypes, $workModes,
              $experienceLevels (optional), $formId, $submitLabel (optional),
              $categoryCounts / $workModeCounts / $experienceCounts (optional facet maps)
     Params map 1:1 to JobSearchService filters — no dead controls. --}}
@php
    $experienceLevels = $experienceLevels ?? collect();
    $fid = $formId;
    $categoryCounts = $categoryCounts ?? collect();
    $workModeCounts = $workModeCounts ?? collect();
    $experienceCounts = $experienceCounts ?? collect();

    // Selected-count helper for collapse badges
    $countFor = function (string $key) use ($filters) {
        $v = $filters[$key] ?? null;
        if (is_array($v)) return count(array_filter($v, fn ($x) => $x !== '' && $x !== null));
        return ($v !== null && $v !== '') ? 1 : 0;
    };

    // Params this form manages — anything else in $filters is preserved
    // as hidden inputs so applied filters are never silently dropped.
    $managedKeys = [
        'q', 'location', 'sort', 'page',
        'categories', 'job_types', 'work_modes', 'experience_levels',
        'min_salary', 'max_salary', 'posted_within',
        'is_remote', 'remote', 'fresher', 'internship', 'featured', 'verified_company',
    ];
@endphp

<form action="{{ route('jobs.index') }}" method="GET" id="{{ $fid }}" class="jp-filter-form" role="search">
    {{-- Preserve keyword / location search --}}
    <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
    <input type="hidden" name="location" value="{{ $filters['location'] ?? '' }}">

    {{-- Preserve any params this form does not manage (e.g. company, industry, skills) --}}
    @foreach($filters as $key => $value)
        @continue(in_array($key, $managedKeys, true))
        @if(is_array($value))
            @foreach($value as $v)
                <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
            @endforeach
        @else
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    {{-- ── Sort ── --}}
    <div class="filter-group jp-filter-static">
        <label class="filter-group-title mb-1" for="{{ $fid }}-sort">Sort by</label>
        <select name="sort" id="{{ $fid }}-sort" class="form-select form-select-sm filter-input">
            <option value="relevance" {{ ($filters['sort'] ?? 'relevance') === 'relevance' ? 'selected' : '' }}>Most relevant</option>
            <option value="latest" {{ ($filters['sort'] ?? '') === 'latest' ? 'selected' : '' }}>Newest first</option>
            <option value="highest_salary" {{ ($filters['sort'] ?? '') === 'highest_salary' ? 'selected' : '' }}>Highest salary</option>
            <option value="lowest_salary" {{ ($filters['sort'] ?? '') === 'lowest_salary' ? 'selected' : '' }}>Lowest salary</option>
            <option value="popular" {{ ($filters['sort'] ?? '') === 'popular' ? 'selected' : '' }}>Most popular</option>
        </select>
    </div>

    {{-- ── Collapsible: Department (categories) — first, Naukri-style ── --}}
    @if($categories->count())
    <div class="jp-filter-group">
        <button type="button" class="jp-filter-toggle" data-bs-toggle="collapse" data-bs-target="#{{ $fid }}-cat" aria-expanded="true">
            <span>Department
                @if($countFor('categories'))<span class="jp-filter-count">{{ $countFor('categories') }}</span>@endif
            </span>
            <i class="bi bi-chevron-down jp-filter-chevron"></i>
        </button>
        <div class="collapse show" id="{{ $fid }}-cat">
            <div class="jp-filter-body">
                @foreach($categories->take(6) as $cat)
                <label class="filter-check">
                    <input type="checkbox" name="categories[]" value="{{ $cat->id }}"
                        {{ in_array((string) $cat->id, array_map('strval', (array)($filters['categories'] ?? []))) ? 'checked' : '' }}>
                    <span class="flex-grow-1 text-truncate">{{ $cat->name }}</span>
                    @if(($categoryCounts[$cat->id] ?? 0) > 0)<span class="jp-facet-count">({{ number_format($categoryCounts[$cat->id]) }})</span>@endif
                </label>
                @endforeach
                @if($categories->count() > 6)
                <div class="collapse" id="{{ $fid }}-cat-more">
                    @foreach($categories->slice(6) as $cat)
                    <label class="filter-check">
                        <input type="checkbox" name="categories[]" value="{{ $cat->id }}"
                            {{ in_array((string) $cat->id, array_map('strval', (array)($filters['categories'] ?? []))) ? 'checked' : '' }}>
                        <span class="flex-grow-1 text-truncate">{{ $cat->name }}</span>
                        @if(($categoryCounts[$cat->id] ?? 0) > 0)<span class="jp-facet-count">({{ number_format($categoryCounts[$cat->id]) }})</span>@endif
                    </label>
                    @endforeach
                </div>
                <a href="#{{ $fid }}-cat-more" data-bs-toggle="collapse" class="small text-link jp-view-more">View More</a>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- ── Collapsible: Work mode ── --}}
    @if($workModes->count())
    <div class="jp-filter-group">
        <button type="button" class="jp-filter-toggle" data-bs-toggle="collapse" data-bs-target="#{{ $fid }}-wm" aria-expanded="true">
            <span>Work mode
                @if($countFor('work_modes'))<span class="jp-filter-count">{{ $countFor('work_modes') }}</span>@endif
            </span>
            <i class="bi bi-chevron-down jp-filter-chevron"></i>
        </button>
        <div class="collapse show" id="{{ $fid }}-wm">
            <div class="jp-filter-body">
                @foreach($workModes as $mode)
                <label class="filter-check">
                    <input type="checkbox" name="work_modes[]" value="{{ $mode->id }}"
                        {{ in_array((string) $mode->id, array_map('strval', (array)($filters['work_modes'] ?? []))) ? 'checked' : '' }}>
                    <span class="flex-grow-1">{{ $mode->name }}</span>
                    @if(($workModeCounts[$mode->id] ?? 0) > 0)<span class="jp-facet-count">({{ number_format($workModeCounts[$mode->id]) }})</span>@endif
                </label>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- ── Collapsible: Job type ── --}}
    @if($jobTypes->count())
    <div class="jp-filter-group">
        <button type="button" class="jp-filter-toggle" data-bs-toggle="collapse" data-bs-target="#{{ $fid }}-jt" aria-expanded="{{ $countFor('job_types') ? 'true' : 'false' }}">
            <span>Job Type
                @if($countFor('job_types'))<span class="jp-filter-count">{{ $countFor('job_types') }}</span>@endif
            </span>
            <i class="bi bi-chevron-down jp-filter-chevron"></i>
        </button>
        <div class="collapse {{ $countFor('job_types') ? 'show' : '' }}" id="{{ $fid }}-jt">
            <div class="jp-filter-body">
                @foreach($jobTypes as $type)
                <label class="filter-check">
                    <input type="checkbox" name="job_types[]" value="{{ $type->id }}"
                        {{ in_array((string) $type->id, array_map('strval', (array)($filters['job_types'] ?? []))) ? 'checked' : '' }}>
                    {{ $type->name }}
                </label>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- ── Collapsible: Experience level ── --}}
    @if($experienceLevels->count())
    <div class="jp-filter-group">
        <button type="button" class="jp-filter-toggle" data-bs-toggle="collapse" data-bs-target="#{{ $fid }}-exp" aria-expanded="true">
            <span>Experience
                @if($countFor('experience_levels'))<span class="jp-filter-count">{{ $countFor('experience_levels') }}</span>@endif
            </span>
            <i class="bi bi-chevron-down jp-filter-chevron"></i>
        </button>
        <div class="collapse show" id="{{ $fid }}-exp">
            <div class="jp-filter-body">
                @foreach($experienceLevels as $level)
                <label class="filter-check">
                    <input type="checkbox" name="experience_levels[]" value="{{ $level->id }}"
                        {{ in_array((string) $level->id, array_map('strval', (array)($filters['experience_levels'] ?? []))) ? 'checked' : '' }}>
                    <span class="flex-grow-1">{{ $level->name }}</span>
                    @if(($experienceCounts[$level->id] ?? 0) > 0)<span class="jp-facet-count">({{ number_format($experienceCounts[$level->id]) }})</span>@endif
                </label>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- ── Collapsible: Salary range ── --}}
    <div class="jp-filter-group">
        <button type="button" class="jp-filter-toggle" data-bs-toggle="collapse" data-bs-target="#{{ $fid }}-sal" aria-expanded="{{ ($filters['min_salary'] ?? '') !== '' || ($filters['max_salary'] ?? '') !== '' ? 'true' : 'false' }}">
            <span>Salary Range
                @if(($filters['min_salary'] ?? '') !== '' || ($filters['max_salary'] ?? '') !== '')<span class="jp-filter-count">1</span>@endif
            </span>
            <i class="bi bi-chevron-down jp-filter-chevron"></i>
        </button>
        <div class="collapse {{ ($filters['min_salary'] ?? '') !== '' || ($filters['max_salary'] ?? '') !== '' ? 'show' : '' }}" id="{{ $fid }}-sal">
            <div class="jp-filter-body">
                <label class="form-label small text-muted mb-1">Minimum</label>
                <select name="min_salary" class="form-select form-select-sm filter-input mb-2">
                    <option value="">Any minimum</option>
                    @foreach([300000 => '₹3 LPA+', 500000 => '₹5 LPA+', 800000 => '₹8 LPA+', 1200000 => '₹12 LPA+', 2000000 => '₹20 LPA+', 5000000 => '₹50 LPA+'] as $v => $label)
                    <option value="{{ $v }}" {{ ($filters['min_salary'] ?? '') == $v ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="form-label small text-muted mb-1">Maximum</label>
                <select name="max_salary" class="form-select form-select-sm filter-input">
                    <option value="">Any maximum</option>
                    @foreach([500000 => 'Up to ₹5 LPA', 800000 => 'Up to ₹8 LPA', 1200000 => 'Up to ₹12 LPA', 2000000 => 'Up to ₹20 LPA', 5000000 => 'Up to ₹50 LPA'] as $v => $label)
                    <option value="{{ $v }}" {{ ($filters['max_salary'] ?? '') == $v ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- ── Collapsible: Date posted ── --}}
    <div class="jp-filter-group">
        <button type="button" class="jp-filter-toggle" data-bs-toggle="collapse" data-bs-target="#{{ $fid }}-date" aria-expanded="{{ ($filters['posted_within'] ?? '') !== '' ? 'true' : 'false' }}">
            <span>Date Posted
                @if(($filters['posted_within'] ?? '') !== '')<span class="jp-filter-count">1</span>@endif
            </span>
            <i class="bi bi-chevron-down jp-filter-chevron"></i>
        </button>
        <div class="collapse {{ ($filters['posted_within'] ?? '') !== '' ? 'show' : '' }}" id="{{ $fid }}-date">
            <div class="jp-filter-body">
                <label class="filter-check">
                    <input type="radio" name="posted_within" value="" {{ ($filters['posted_within'] ?? '') === '' ? 'checked' : '' }}> Any time
                </label>
                @foreach([1 => 'Last 24 hours', 3 => 'Last 3 days', 7 => 'Last week', 14 => 'Last 2 weeks', 30 => 'Last month'] as $d => $label)
                <label class="filter-check">
                    <input type="radio" name="posted_within" value="{{ $d }}" {{ ($filters['posted_within'] ?? '') == $d ? 'checked' : '' }}>
                    {{ $label }}
                </label>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── Collapsible: Quick filters ── --}}
    <div class="jp-filter-group">
        <button type="button" class="jp-filter-toggle" data-bs-toggle="collapse" data-bs-target="#{{ $fid }}-flags" aria-expanded="true">
            <span>Quick Filters</span>
            <i class="bi bi-chevron-down jp-filter-chevron"></i>
        </button>
        <div class="collapse show" id="{{ $fid }}-flags">
            <div class="jp-filter-body">
                <label class="filter-check"><input type="checkbox" name="is_remote" value="1" {{ !empty($filters['is_remote']) || !empty($filters['remote']) ? 'checked' : '' }}> Remote jobs</label>
                <label class="filter-check"><input type="checkbox" name="fresher" value="1" {{ !empty($filters['fresher']) ? 'checked' : '' }}> Fresher friendly</label>
                <label class="filter-check"><input type="checkbox" name="internship" value="1" {{ !empty($filters['internship']) ? 'checked' : '' }}> Internships</label>
                <label class="filter-check"><input type="checkbox" name="featured" value="1" {{ !empty($filters['featured']) ? 'checked' : '' }}> Featured jobs</label>
                <label class="filter-check"><input type="checkbox" name="verified_company" value="1" {{ !empty($filters['verified_company']) ? 'checked' : '' }}> Verified companies</label>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-primary flex-grow-1">{{ $submitLabel ?? 'Apply Filters' }}</button>
        <a href="{{ route('jobs.index') }}" class="btn btn-outline-secondary" title="Clear all filters"><i class="bi bi-x-lg"></i></a>
    </div>
</form>
