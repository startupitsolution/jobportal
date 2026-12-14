{{-- Job list — rendered both server-side and via AJAX filter responses.
     Expects: $jobs, $filters, $categories, $jobTypes, $workModes, $savedJobIds, $total --}}
@php
    $experienceLevels = $experienceLevels ?? \App\Models\ExperienceLevel::where('is_active', true)->orderBy('sort_order')->get();

    // ── Active-filter chips (self-contained so AJAX re-renders stay correct) ──
    $nameMaps = [
        'categories'        => $categories->pluck('name', 'id'),
        'job_types'         => $jobTypes->pluck('name', 'id'),
        'work_modes'        => $workModes->pluck('name', 'id'),
        'experience_levels' => $experienceLevels->pluck('name', 'id'),
    ];
    $postedLabels = [1 => 'Last 24 hours', 3 => 'Last 3 days', 7 => 'Last week', 14 => 'Last 2 weeks', 30 => 'Last month'];
    $sortLabels = ['relevance' => 'Most relevant', 'latest' => 'Newest', 'highest_salary' => 'Highest salary', 'lowest_salary' => 'Lowest salary', 'popular' => 'Most popular'];

    $chips = [];
    $scalarChips = [
        'q' => fn ($v) => '“' . $v . '”',
        'location' => fn ($v) => $v,
        'company' => fn ($v) => 'Company: ' . $v,
        'title' => fn ($v) => 'Title: ' . $v,
        'industry' => fn ($v) => 'Industry: ' . $v,
        'qualification' => fn ($v) => 'Qualification filter',
        'min_salary' => fn ($v) => 'Min ₹' . rtrim(rtrim(number_format($v / 100000, 1), '0'), '.') . ' LPA',
        'max_salary' => fn ($v) => 'Max ₹' . rtrim(rtrim(number_format($v / 100000, 1), '0'), '.') . ' LPA',
        'posted_within' => fn ($v) => $postedLabels[(int) $v] ?? 'Posted: ' . $v,
        'is_remote' => fn ($v) => 'Remote',
        'remote' => fn ($v) => 'Remote',
        'fresher' => fn ($v) => 'Fresher friendly',
        'internship' => fn ($v) => 'Internship',
        'featured' => fn ($v) => 'Featured',
        'verified_company' => fn ($v) => 'Verified companies',
    ];
    foreach ($scalarChips as $key => $labelFn) {
        if (!isset($filters[$key]) || $filters[$key] === '' || $filters[$key] === null) continue;
        if ($key === 'remote' && !empty($filters['is_remote'])) continue; // dedupe remote
        $f = $filters; unset($f[$key], $f['page']);
        $chips[] = ['label' => $labelFn($filters[$key]), 'url' => route('jobs.index', $f)];
    }
    foreach ($nameMaps as $key => $map) {
        foreach ((array) ($filters[$key] ?? []) as $id) {
            if ($id === '' || $id === null) continue;
            $f = $filters;
            $items = array_values(array_filter((array) ($f[$key] ?? []), fn ($x) => (string) $x !== (string) $id));
            if ($items) { $f[$key] = $items; } else { unset($f[$key]); }
            unset($f['page']);
            $chips[] = ['label' => $map[$id] ?? $map[(int) $id] ?? ('#' . $id), 'url' => route('jobs.index', $f)];
        }
    }
    if (($filters['sort'] ?? 'relevance') !== 'relevance' && isset($sortLabels[$filters['sort'] ?? ''])) {
        $f = $filters; unset($f['sort'], $f['page']);
        $chips[] = ['label' => 'Sort: ' . $sortLabels[$filters['sort']], 'url' => route('jobs.index', $f)];
    }
@endphp

@if(count($chips))
<div class="jp-chips" aria-label="Active filters">
    @foreach($chips as $chip)
    <a href="{{ $chip['url'] }}" class="jp-chip" title="Remove filter">
        {{ $chip['label'] }} <i class="bi bi-x"></i>
    </a>
    @endforeach
    <a href="{{ route('jobs.index') }}" class="jp-chip jp-chip-clear"><i class="bi bi-x-circle"></i> Clear all</a>
</div>
@endif

@if($jobs->count())
    <div class="job-list-v2" aria-live="polite">
        @foreach($jobs as $job)
            @include('website.jobs.partials.card')
        @endforeach
    </div>
@else
    <div class="empty-state">
        <i class="bi bi-search display-4 text-muted"></i>
        <h5 class="mt-3">No jobs found</h5>
        <p class="text-muted">Try adjusting your filters or search for something else.</p>
        <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary">Clear filters</a>
    </div>
@endif
