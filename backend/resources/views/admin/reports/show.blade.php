@extends('layouts.dashboard')
@section('title', $title)
@section('page_title', $title)
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.reports.index') }}">Reports</a></li>
<li class="breadcrumb-item active">{{ $title }}</li>
@endsection

@php
    $chartJson = json_encode($data['charts']);
    $exportParams = $range->queryParams($filters);
    $baseParams = $range->queryParams();
@endphp

@section('content')
{{-- ── Header ─────────────────────────────────────────────── --}}
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h4 class="mb-1 fw-800">{{ $title }}</h4>
        <p class="text-muted mb-0 fs-13">
            {{ $range->label() }} · Generated {{ now()->format('M j, Y H:i') }}
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <div class="dropdown">
            <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i>Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('admin.reports.export', ['type' => $type] + $exportParams + ['format' => 'csv']) }}"><i class="bi bi-filetype-csv me-2"></i>CSV</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.reports.export', ['type' => $type] + $exportParams + ['format' => 'xls']) }}"><i class="bi bi-file-earmark-excel me-2"></i>Excel (.xls)</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.reports.export', ['type' => $type] + $exportParams + ['format' => 'pdf']) }}" target="_blank"><i class="bi bi-file-earmark-pdf me-2"></i>PDF</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.reports.export', ['type' => $type] + $exportParams + ['format' => 'print', 'auto' => 1]) }}" target="_blank"><i class="bi bi-printer me-2"></i>Print</a></li>
            </ul>
        </div>
        <a href="{{ route('admin.reports.show', $type) }}?{{ http_build_query($baseParams) }}" class="btn btn-outline-secondary btn-sm" title="Refresh">
            <i class="bi bi-arrow-clockwise"></i>
        </a>
        <a href="{{ route('admin.reports.index') }}?{{ http_build_query($baseParams) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Reports
        </a>
    </div>
</div>

{{-- ── Date range filter ──────────────────────────────────── --}}
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            @foreach(['q','sort','dir','status','user_type','verification_status','featured','template_type'] as $fk)
                @if(is_array($filters[$fk] ?? null))
                    @foreach($filters[$fk] as $fv)<input type="hidden" name="{{ $fk }}[]" value="{{ $fv }}">@endforeach
                @elseif(isset($filters[$fk]) && $filters[$fk] !== null && $filters[$fk] !== '')
                    <input type="hidden" name="{{ $fk }}" value="{{ $filters[$fk] }}">
                @endif
            @endforeach
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1 fw-semibold">Period</label>
                <select name="preset" class="form-select form-select-sm" onchange="this.form.querySelectorAll('.custom-range').forEach(e=>e.classList.toggle('d-none', this.value!=='custom'))">
                    @foreach($presets as $key => $label)
                        <option value="{{ $key }}" @selected($range->preset === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2 custom-range {{ $range->preset === 'custom' ? '' : 'd-none' }}">
                <label class="form-label small mb-1 fw-semibold">From</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ $range->customFrom }}">
            </div>
            <div class="col-6 col-md-2 custom-range {{ $range->preset === 'custom' ? '' : 'd-none' }}">
                <label class="form-label small mb-1 fw-semibold">To</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ $range->customTo }}">
            </div>
            <div class="col-12 col-md-3">
                <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Apply</button>
                <a href="{{ route('admin.reports.show', $type) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- ── Summary KPI cards ──────────────────────────────────── --}}
<div class="row g-3 mb-4">
    @foreach($data['summary'] as $kpi)
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-icon {{ $kpi['color'] ?? 'kpi-purple' }}"><i class="bi {{ $kpi['icon'] ?? 'bi-bar-chart' }}"></i></div>
            <div class="min-w-0">
                <div class="kpi-value" style="font-size:1.3rem">{{ $kpi['value'] }}</div>
                <div class="kpi-label text-truncate">{{ $kpi['label'] }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Charts ─────────────────────────────────────────────── --}}
@if(!empty($data['charts']))
<div class="row g-3 mb-4">
    @foreach($data['charts'] as $i => $chart)
    <div class="col-12 {{ count($data['charts']) > 1 ? 'col-xl-6' : 'col-xl-8' }}">
        <div class="card h-100"><div class="card-body">
            <h6 class="fw-bold mb-3">{{ $chart['title'] }}</h6>
            <div style="height:280px" class="d-flex align-items-center justify-content-center">
                <canvas id="reportChart{{ $i }}" style="max-width:100%"></canvas>
            </div>
        </div></div>
    </div>
    @endforeach
</div>
@endif

{{-- ── Filters + table ────────────────────────────────────── --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <form method="GET" class="d-flex gap-2 flex-wrap flex-grow-1" id="tableFilterForm">
            @foreach($baseParams as $k => $v)
                @if($v !== null && $v !== '')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
            @endforeach
            @if(!empty($filters['sort']))<input type="hidden" name="sort" value="{{ $filters['sort'] }}">@endif
            @if(!empty($filters['dir']))<input type="hidden" name="dir" value="{{ $filters['dir'] }}">@endif
            <input type="text" name="q" class="form-control form-control-sm" style="max-width:240px" placeholder="Search…" value="{{ $filters['q'] ?? '' }}">
            @foreach($data['filter_options'] as $fname => $options)
                @php $current = $filters[$fname] ?? null; @endphp
                <select name="{{ $fname }}" class="form-select form-select-sm" style="max-width:160px" data-autosubmit>
                    <option value="">{{ ucfirst(str_replace('_', ' ', $fname)) }}: All</option>
                    @foreach($options as $val => $label)
                        <option value="{{ $val }}" @selected($current === $val || (is_array($current) && in_array($val, $current)))>{{ $label }}</option>
                    @endforeach
                </select>
            @endforeach
            <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
        </form>
        <span class="text-muted small">{{ $data['rows']->total() }} record(s)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    @foreach($data['columns'] as $col)
                        @php
                            $sortKey = $col['key'];
                            $isSorted = ($filters['sort'] ?? null) === $sortKey;
                            $nextDir = $isSorted && ($filters['dir'] ?? 'desc') === 'desc' ? 'asc' : 'desc';
                            $sortParams = $exportParams;
                            $sortParams['sort'] = $sortKey;
                            $sortParams['dir'] = $nextDir;
                        @endphp
                        <th>
                            @if($col['sortable'] ?? false)
                                <a href="{{ route('admin.reports.show', $type) }}?{{ http_build_query($sortParams) }}" class="text-decoration-none text-dark">
                                    {{ $col['label'] }}
                                    <i class="bi bi-arrow-{{ $isSorted ? ($filters['dir'] === 'asc' ? 'up' : 'down') : 'downward' }}-short fs-7 {{ $isSorted ? '' : 'text-muted opacity-50' }}"></i>
                                </a>
                            @else
                                {{ $col['label'] }}
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($data['rows'] as $row)
                <tr>
                    @foreach($data['columns'] as $col)
                        @php $cell = $row[$col['key']] ?? '—'; @endphp
                        <td>
                            @if($col['key'] === 'company' && !empty($row['logo']))
                                <span class="d-flex align-items-center gap-2">
                                    <img src="{{ asset('storage/' . $row['logo']) }}" alt="" style="width:28px;height:28px;border-radius:8px;object-fit:cover">
                                    {{ $cell }}
                                </span>
                            @elseif($col['key'] === 'rank')
                                {{ $loop->parent->iteration + ($data['rows']->firstItem() ?? 1) - 1 }}
                            @else
                                {{ $cell }}
                            @endif
                        </td>
                    @endforeach
                </tr>
                @empty
                <tr><td colspan="{{ count($data['columns']) }}">
                    <div class="empty-state py-5">
                        <i class="bi bi-bar-chart"></i>
                        <div class="fw-semibold mt-2">No data for the selected period</div>
                        <div class="text-muted small">Try a different date range or filters.</div>
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($data['rows']->hasPages())
    <div class="card-footer bg-transparent">
        {{ $data['rows']->links() }}
    </div>
    @endif
</div>
@endsection

@push('styles')
<style>
.canvas-chart { max-width: 100%; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const charts = @json($chartJson);
    const palette = ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B', '#06B6D4', '#EC4899', '#8B5CF6', '#94A3B8'];

    charts.forEach((cfg, i) => {
        const el = document.getElementById('reportChart' + i);
        if (!el) return;
        const isDoughnut = cfg.type === 'doughnut';
        const isHBar = cfg.type === 'horizontalBar';
        const ds = (cfg.datasets || []).map((d, j) => {
            const base = { label: d.label || '', data: d.data || [] };
            if (isDoughnut) {
                base.backgroundColor = d.colors || palette;
                base.borderWidth = 1;
            } else if (isHBar) {
                base.backgroundColor = d.color || palette[j % palette.length];
                base.borderRadius = 6;
            } else {
                base.borderColor = d.color || palette[j % palette.length];
                base.backgroundColor = (d.color || palette[j % palette.length]) + '22';
                base.borderWidth = 2;
                base.tension = 0.35;
                base.fill = cfg.type === 'line' || d.type === 'line';
                base.pointRadius = 0;
                base.pointHoverRadius = 4;
                if (d.type) base.type = d.type;
            }
            return base;
        });

        const options = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: isDoughnut ? 'right' : 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
        };
        if (isHBar) options.indexAxis = 'y';
        if (cfg.stacked) options.scales = { x: { stacked: true }, y: { stacked: true } };

        new Chart(el, {
            type: isDoughnut ? 'doughnut' : 'bar',
            data: { labels: cfg.labels || [], datasets: ds },
            options,
        });
    });
})();
</script>
@endpush
