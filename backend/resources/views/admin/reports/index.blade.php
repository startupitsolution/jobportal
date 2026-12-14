@extends('layouts.dashboard')
@section('title', 'Reports & Analytics')
@section('page_title', 'Reports & Analytics')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Reports & Analytics</li>
@endsection

@section('content')
@php
    $chartJson = json_encode($charts);
    $kpiJson = json_encode(collect($kpis)->map(fn ($k) => [
        'key' => $k['key'], 'value' => $k['value'], 'growth' => $k['growth'],
        'direction' => $k['direction'], 'has_previous' => $k['has_previous'],
        'spark' => $k['spark'],
    ])->values());
@endphp

{{-- ── Header ─────────────────────────────────────────────── --}}
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h4 class="mb-1 fw-800">Reports & Analytics</h4>
        <p class="text-muted mb-0 fs-13">
            <span id="rangeLabel">{{ $range->label() }}</span>
            · Last updated <span id="lastUpdated">{{ now()->format('M j, Y H:i') }}</span>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <div class="dropdown">
            <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i>Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('admin.reports.export', ['type' => 'analytics'] + $range->queryParams() + ['compare' => request()->boolean('compare', true) ? 1 : 0]) }}"><i class="bi bi-filetype-csv me-2"></i>KPIs Summary (CSV)</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.reports.show', 'user-registrations') }}?{{ http_build_query($range->queryParams()) }}"><i class="bi bi-file-earmark-bar-graph me-2"></i>Detailed Reports</a></li>
            </ul>
        </div>
        <button class="btn btn-outline-secondary btn-sm" id="refreshBtn" title="Refresh data">
            <i class="bi bi-arrow-clockwise"></i>
        </button>
    </div>
</div>

{{-- ── Date filters ────────────────────────────────────────── --}}
<div class="card mb-4" id="filterCard">
    <div class="card-body py-3">
        <form id="rangeForm" class="row g-2 align-items-end" data-ajax-range>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1 fw-semibold">Period</label>
                <select name="preset" class="form-select form-select-sm" id="presetSelect">
                    @foreach($presets as $key => $label)
                        <option value="{{ $key }}" @selected($range->preset === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2 custom-range d-none">
                <label class="form-label small mb-1 fw-semibold">From</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ $range->customFrom }}">
            </div>
            <div class="col-6 col-md-2 custom-range d-none">
                <label class="form-label small mb-1 fw-semibold">To</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ $range->customTo }}">
            </div>
            <div class="col-12 col-md-3 d-flex align-items-center gap-3">
                <input type="hidden" name="compare" value="0">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="compare" value="1" id="compareChk" @checked(true)>
                    <label class="form-check-label small" for="compareChk">Compare previous period</label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm ms-auto" id="applyRange">
                    <i class="bi bi-funnel me-1"></i>Apply
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── KPI cards ───────────────────────────────────────────── --}}
<div class="row g-3 mb-4" id="kpiGrid">
    @foreach($kpis as $kpi)
    <div class="col-6 col-xl-3" data-kpi-card="{{ $kpi['key'] }}">
        <a href="{{ $kpi['report_url'] }}" class="text-decoration-none">
            <div class="kpi-card h-100">
                <div class="kpi-icon {{ $kpi['color'] }}"><i class="bi {{ $kpi['icon'] }}"></i></div>
                <div class="flex-grow-1 min-w-0">
                    <div class="kpi-label text-truncate">{{ $kpi['label'] }}</div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="kpi-value" data-kpi-value>{{ $kpi['value'] }}</span>
                        <span class="badge {{ $kpi['direction'] === 'up' ? 'bg-success-subtle text-success' : ($kpi['direction'] === 'down' ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary') }}"
                              data-kpi-growth
                              title="{{ $kpi['has_previous'] ? 'vs previous period' : 'No prior-period data' }}">
                            @if($kpi['growth'] !== null)
                                <i class="bi bi-arrow-{{ $kpi['direction'] === 'up' ? 'up' : 'down' }}-right"></i> {{ abs($kpi['growth']) }}%
                            @elseif($kpi['has_previous'])
                                0%
                            @else
                                New
                            @endif
                        </span>
                    </div>
                    <canvas class="sparkline mt-1" data-spark="{{ $kpi['key'] }}" height="26"></canvas>
                    <div class="small text-primary mt-1">View report <i class="bi bi-arrow-right"></i></div>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>

{{-- ── Charts ──────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-8">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">User Registration Trends</h6>
            <div style="height:300px"><canvas id="chartRegistrationTrends"></canvas></div>
        </div></div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">Application Status Distribution</h6>
            <div style="height:300px" class="d-flex align-items-center justify-content-center">
                <canvas id="chartApplicationStatus"></canvas>
            </div>
        </div></div>
    </div>
    <div class="col-12 col-xl-8">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">Job Postings & Applications</h6>
            <div style="height:300px"><canvas id="chartJobTrends"></canvas></div>
        </div></div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">Recruitment Funnel</h6>
            <div style="height:300px"><canvas id="chartFunnel"></canvas></div>
        </div></div>
    </div>
    <div class="col-12 col-xl-8">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">Revenue & Payments</h6>
            <div style="height:300px"><canvas id="chartRevenueTrends"></canvas></div>
        </div></div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">User Distribution</h6>
            <div style="height:300px" class="d-flex align-items-center justify-content-center">
                <canvas id="chartUserDistribution"></canvas>
            </div>
        </div></div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">Popular Job Categories</h6>
            <div style="height:300px"><canvas id="chartPopularCategories"></canvas></div>
        </div></div>
    </div>
    <div class="col-12 col-xl-8">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">Subscription Performance</h6>
            <div style="height:300px"><canvas id="chartSubscriptionPerformance"></canvas></div>
        </div></div>
    </div>
</div>

{{-- ── Detailed report modules ─────────────────────────────── --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0">Detailed Reports</h6>
    <span class="text-muted small">All reports respect the selected period</span>
</div>
<div class="row g-3 mb-2" id="reportGrid">
    @foreach($reports as $key => $label)
    <div class="col-6 col-md-4 col-lg-3">
        <a href="{{ route('admin.reports.show', $key) }}?{{ http_build_query($range->queryParams()) }}" class="text-decoration-none">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="kpi-icon bg-primary-subtle text-primary flex-shrink-0" style="width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center">
                        <i class="bi {{ match($key) {
                            'user-registrations' => 'bi-person-plus',
                            'job-postings' => 'bi-briefcase',
                            'applications' => 'bi-file-earmark-person',
                            'revenue' => 'bi-currency-dollar',
                            'companies' => 'bi-building',
                            'subscriptions' => 'bi-gem',
                            'top-employers' => 'bi-trophy',
                            'resumes' => 'bi-journal-text',
                            default => 'bi-bar-chart',
                        } }} fs-5"></i>
                    </div>
                    <div>
                        <div class="fw-semibold text-dark small">{{ $label }}</div>
                        <div class="text-muted" style="font-size:.72rem">Open report →</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>
@endsection

@push('styles')
<style>
.sparkline { width: 100%; height: 26px; }
.up { color: #22C55E; } .down { color: #EF4444; } .flat { color: #94A3B8; }
@keyframes rp-spin { to { transform: rotate(360deg); } }
.spin { animation: rp-spin .8s linear infinite; display: inline-block; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const palette = ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B', '#06B6D4', '#EC4899', '#8B5CF6', '#94A3B8'];
    const charts = @json($chartJson);
    const kpiIndex = @json($kpiJson);
    const chartInstances = {};
    const sparkInstances = {};

    const axisBase = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
    };

    function renderMain(canvasId, cfg) {
        const el = document.getElementById(canvasId);
        if (!el || !cfg) return;
        if (chartInstances[canvasId]) chartInstances[canvasId].destroy();

        const isDoughnut = cfg.type === 'doughnut';
        const isHBar = cfg.type === 'horizontalBar';
        const ds = (cfg.datasets || []).map((d, i) => {
            const base = {
                label: d.label || '',
                data: d.data || [],
            };
            if (isDoughnut) {
                base.backgroundColor = d.colors || palette;
                base.borderWidth = 1;
            } else if (isHBar) {
                base.backgroundColor = d.color || palette[i % palette.length];
                base.borderRadius = 6;
            } else {
                base.borderColor = d.color || palette[i % palette.length];
                base.backgroundColor = (d.color || palette[i % palette.length]) + '22';
                base.borderWidth = 2;
                base.tension = 0.35;
                base.fill = cfg.type === 'line' || d.type === 'line';
                base.pointRadius = 0;
                base.pointHoverRadius = 4;
                if (d.type) base.type = d.type;
            }
            return base;
        });

        const options = JSON.parse(JSON.stringify(axisBase));
        if (isDoughnut) {
            options.plugins.legend.position = 'right';
        }
        if (isHBar) {
            options.indexAxis = 'y';
        }
        if (cfg.stacked) {
            options.scales = {
                x: { stacked: true, ticks: { precision: 0 } },
                y: { stacked: true },
            };
        }

        chartInstances[canvasId] = new Chart(el, {
            type: isDoughnut ? 'doughnut' : 'bar',
            data: { labels: cfg.labels || [], datasets: ds },
            options,
        });
    }

    function renderSparklines(kpis) {
        document.querySelectorAll('canvas[data-spark]').forEach(cv => {
            const key = cv.dataset.spark;
            const kpi = (kpis || []).find(k => k.key === key);
            if (!kpi || !kpi.spark || !kpi.spark.length) return;
            if (sparkInstances[key]) sparkInstances[key].destroy();
            sparkInstances[key] = new Chart(cv, {
                type: 'line',
                data: { labels: kpi.spark.map((_, i) => i), datasets: [{
                    data: kpi.spark,
                    borderColor: '#7138E8',
                    borderWidth: 1.5,
                    pointRadius: 0,
                    tension: 0.4,
                    fill: true,
                    backgroundColor: '#7138E8'.length ? 'rgba(113,56,232,0.08)' : '',
                }] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { enabled: false } },
                    scales: { x: { display: false }, y: { display: false } },
                },
            });
        });
    }

    const chartMap = {
        chartRegistrationTrends: 'registrationTrends',
        chartApplicationStatus: 'applicationStatus',
        chartJobTrends: 'jobTrends',
        chartFunnel: 'funnel',
        chartRevenueTrends: 'revenueTrends',
        chartUserDistribution: 'userDistribution',
        chartPopularCategories: 'popularCategories',
        chartSubscriptionPerformance: 'subscriptionPerformance',
    };

    function renderAll(data) {
        const ch = data.charts || charts;
        Object.entries(chartMap).forEach(([id, key]) => renderMain(id, ch[key]));
        renderSparklines(data.kpis || kpiIndex);
    }

    function updateKpis(kpis) {
        if (!kpis) return;
        kpis.forEach(k => {
            const card = document.querySelector(`[data-kpi-card="${k.key}"]`);
            if (!card) return;
            const val = card.querySelector('[data-kpi-value]');
            const badge = card.querySelector('[data-kpi-growth]');
            if (val) val.textContent = k.value;
            if (badge) {
                const up = k.direction === 'up', down = k.direction === 'down';
                badge.className = 'badge ' + (up ? 'bg-success-subtle text-success' : down ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary');
                badge.title = k.has_previous ? 'vs previous period' : 'No prior-period data';
                badge.innerHTML = k.growth !== null
                    ? `<i class="bi bi-arrow-${up ? 'up' : 'down'}-right"></i> ${Math.abs(k.growth)}%`
                    : (k.has_previous ? '0%' : 'New');
            }
        });
    }

    // Initial render
    renderAll({ charts, kpis: kpiIndex });

    // ── AJAX range filtering ────────────────────────────────
    const form = document.getElementById('rangeForm');
    const presetSelect = document.getElementById('presetSelect');
    const refreshBtn = document.getElementById('refreshBtn');

    function toggleCustom() {
        const isCustom = presetSelect.value === 'custom';
        document.querySelectorAll('.custom-range').forEach(el => el.classList.toggle('d-none', !isCustom));
    }
    presetSelect.addEventListener('change', toggleCustom);
    toggleCustom();

    function rangeParams() {
        const p = new URLSearchParams(new FormData(form));
        // don't send compare= unchecked value issues — FormData includes only checked
        return p;
    }

    async function applyRange(push = true) {
        const params = rangeParams();
        const url = '{{ route('admin.reports.analytics') }}?' + params.toString();
        refreshBtn.classList.add('fa-spin');
        refreshBtn.querySelector('i').classList.add('spin');
        try {
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Failed');
            const data = await res.json();
            updateKpis(data.kpis);
            renderAll(data);
            document.getElementById('lastUpdated').textContent = new Date().toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            document.getElementById('rangeLabel').textContent = data.range;
            if (push) history.pushState(null, '', '?' + params.toString());
        } catch (e) {
            // Fall back to full reload
            window.location.search = '?' + params.toString();
        } finally {
            refreshBtn.querySelector('i').classList.remove('spin');
        }
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        applyRange(true);
    });

    // Auto-apply on preset/compare change (except custom which needs Apply for dates)
    presetSelect.addEventListener('change', () => {
        if (presetSelect.value !== 'custom') applyRange(true);
    });
    document.getElementById('compareChk').addEventListener('change', () => applyRange(true));
    refreshBtn.addEventListener('click', () => applyRange(false));

    window.addEventListener('popstate', () => {
        window.location.reload();
    });
})();
</script>
@endpush
