@extends('layouts.dashboard')
@section('title', 'Analytics')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Analytics')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Analytics</li>
@endsection

@php
    $totalApplications = $applicationsByDay->sum();
    $funnelOrder = ['applied', 'in_review', 'shortlisted', 'interview_scheduled', 'assessment', 'offered', 'hired', 'rejected', 'withdrawn'];
    $funnelData = collect($funnelOrder)->mapWithKeys(fn ($s) => [$s => (int) ($funnel[$s] ?? 0)]);
    foreach ($funnel as $status => $cnt) {
        if (!$funnelData->has($status)) $funnelData->put($status, (int) $cnt);
    }
    $funnelTotal = $funnelData->sum();
    $hiredCount = (int) ($funnel['hired'] ?? 0);
    $conversionRate = $funnelTotal > 0 ? round($hiredCount / $funnelTotal * 100, 1) : 0;
    $funnelLabels = ['applied' => 'Applied', 'in_review' => 'In Review', 'shortlisted' => 'Shortlisted', 'interview_scheduled' => 'Interview Scheduled', 'assessment' => 'Assessment', 'offered' => 'Offered', 'hired' => 'Hired', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Recruitment Analytics</h4>
        <p class="text-muted mb-0">Applications, pipeline and job performance over the last 30 days.</p>
    </div>
    <a href="{{ route('employer.applicants.board') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-kanban me-1"></i>View Pipeline</a>
</div>

{{-- KPI row --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md">
        <div class="kpi-card h-100"><div class="kpi-icon kpi-blue"><i class="bi bi-inbox-fill"></i></div><div><div class="kpi-value">{{ $totalApplications }}</div><div class="kpi-label">Applications (30d)</div></div></div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card h-100"><div class="kpi-icon kpi-teal"><i class="bi bi-funnel-fill"></i></div><div><div class="kpi-value">{{ $funnelTotal }}</div><div class="kpi-label">Total Applications</div></div></div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card h-100"><div class="kpi-icon kpi-green"><i class="bi bi-person-check-fill"></i></div><div><div class="kpi-value">{{ $hiredCount }}</div><div class="kpi-label">Hired</div></div></div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card h-100"><div class="kpi-icon kpi-purple"><i class="bi bi-graph-up-arrow"></i></div><div><div class="kpi-value">{{ $conversionRate }}%</div><div class="kpi-label">Hire Rate</div></div></div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card h-100"><div class="kpi-icon kpi-amber"><i class="bi bi-briefcase-fill"></i></div><div><div class="kpi-value">{{ $jobPerformance->count() }}</div><div class="kpi-label">Jobs Tracked</div></div></div>
    </div>
</div>

<div class="row g-4 mb-4">
    {{-- Applications over time --}}
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-graph-up me-2 text-primary"></i>Applications Over Time</h6></div>
            <div class="card-body">
                <div style="position:relative;height:280px">
                    <canvas id="applicationsChart"></canvas>
                </div>
                <p class="text-muted xsmall mb-0 mt-2">Last 30 days · all jobs under your company.</p>
            </div>
        </div>
    </div>
    {{-- Funnel --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-funnel me-2 text-primary"></i>Hiring Funnel</h6></div>
            <div class="card-body">
                <div style="position:relative;height:280px">
                    <canvas id="funnelChart"></canvas>
                </div>
                <p class="text-muted xsmall mb-0 mt-2">Current status breakdown across all applications.</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Top jobs --}}
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-trophy me-2 text-primary"></i>Top Performing Jobs</h6>
                <a href="{{ route('employer.jobs.index') }}" class="small fw-semibold">View all jobs</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Job</th><th class="text-center">Views</th><th class="text-center">Applicants</th><th class="text-center">Status</th></tr>
                        </thead>
                        <tbody>
                        @forelse($jobPerformance as $job)
                            <tr>
                                <td>
                                    <a href="{{ route('employer.jobs.show', $job) }}" class="fw-semibold text-decoration-none">{{ $job->title }}</a>
                                    <div class="text-muted small">{{ $job->location }}</div>
                                </td>
                                <td class="text-center">{{ $job->views_count ?? $job->views()->count() }}</td>
                                <td class="text-center fw-semibold">{{ $job->applications_count }}</td>
                                <td class="text-center"><span class="status-badge status-{{ $job->status }}">{{ ucfirst($job->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty-state py-4"><i class="bi bi-briefcase"></i><p class="small mb-0">No jobs posted yet.</p></div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Top sources --}}
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Applications by Job</h6></div>
            <div class="card-body">
                @forelse($topSources as $src)
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold text-truncate me-2">{{ $src->title }}</span>
                        <span class="text-muted">{{ $src->cnt }}</span>
                    </div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar" style="width: {{ $topSources->max('cnt') > 0 ? round($src->cnt / $topSources->max('cnt') * 100) : 0 }}%"></div>
                    </div>
                </div>
                @empty
                <div class="empty-state py-3"><i class="bi bi-inbox"></i><p class="small mb-0">No application data yet.</p></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;

    // Applications over time — fill the last 30 days with zeros
    var rawByDay = @js($applicationsByDay->map(fn ($cnt, $date) => [$date, (int) $cnt])->values()->all());
    var dayMap = {};
    rawByDay.forEach(function (pair) { dayMap[pair[0]] = pair[1]; });
    var labels = [], data = [];
    for (var i = 29; i >= 0; i--) {
        var d = new Date();
        d.setDate(d.getDate() - i);
        var key = d.toISOString().slice(0, 10);
        labels.push(d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }));
        data.push(dayMap[key] || 0);
    }

    var ctx1 = document.getElementById('applicationsChart');
    if (ctx1) {
        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Applications',
                    data: data,
                    borderColor: '#2447F5',
                    backgroundColor: 'rgba(36,71,245,.10)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    // Hiring funnel
    var funnelLabels = @js(collect($funnelData->keys())->map(fn ($s) => $funnelLabels[$s] ?? ucfirst(str_replace('_', ' ', $s)))->values()->all());
    var funnelCounts = @js($funnelData->values()->all());
    var ctx2 = document.getElementById('funnelChart');
    if (ctx2) {
        var brandColors = ['#2447F5', '#7138ED', '#3B82F6', '#13B8A6', '#22C55E', '#F59E0B', '#EF4444', '#64748B', '#94A3B8'];
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: funnelLabels,
                datasets: [{
                    label: 'Candidates',
                    data: funnelCounts,
                    backgroundColor: funnelCounts.map(function (_, i) { return brandColors[i % brandColors.length]; }),
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
});
</script>
@endpush
