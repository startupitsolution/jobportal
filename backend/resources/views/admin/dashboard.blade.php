@extends('layouts.dashboard')
@section('title', 'Admin Dashboard')
@section('page_title', 'Dashboard')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Overview</li>
@endsection

@php
    $deltaBadge = function ($v) {
        $cls = $v > 0 ? 'up' : ($v < 0 ? 'down' : 'flat');
        $icon = $v > 0 ? 'bi-arrow-up-right' : ($v < 0 ? 'bi-arrow-down-right' : 'bi-dash');
        return '<span class="kpi-delta ' . $cls . '"><i class="bi ' . $icon . '"></i>' . abs($v) . '%</span>';
    };
@endphp

@section('content')
{{-- Page head --}}
<div class="admin-page-head">
    <div>
        <h4>Welcome back, {{ Str::before(auth()->user()->name, ' ') }}</h4>
        <p class="page-desc">Here's what's happening on {{ \App\Models\Setting::get('site_name', 'JobPortal') }} today.</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <select class="form-select form-select-sm" id="chartRange" style="width:auto" aria-label="Chart range">
            <option value="7">Last 7 days</option>
            <option value="30" selected>Last 30 days</option>
            <option value="90">Last 90 days</option>
        </select>
        <button type="button" class="btn btn-sm btn-outline-primary" id="chartRefresh" title="Refresh charts"><i class="bi bi-arrow-clockwise"></i></button>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-primary"><i class="bi bi-download me-1"></i>Reports</a>
    </div>
</div>

{{-- KPIs --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></div>{!! $deltaBadge($deltas['users']) !!}</div>
        <div><div class="kpi-value">{{ number_format($stats['candidates']) }}</div><div class="kpi-label">Candidates</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl-3"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon bg-info-subtle text-info"><i class="bi bi-person-badge"></i></div></div>
        <div><div class="kpi-value">{{ number_format($stats['employers']) }}</div><div class="kpi-label">Employers</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl-3"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon bg-warning-subtle text-warning"><i class="bi bi-briefcase"></i></div>{!! $deltaBadge($deltas['jobs']) !!}</div>
        <div><div class="kpi-value">{{ number_format($stats['active_jobs']) }}</div><div class="kpi-label">Active Jobs ({{ number_format($stats['total_jobs']) }} total)</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl-3"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon" style="background:rgba(245,158,11,.14);color:#B45309"><i class="bi bi-hourglass-split"></i></div>
            @if($stats['pending_jobs'] > 0)<a href="{{ route('admin.jobs.index', ['status' => 'pending']) }}" class="kpi-delta down text-decoration-none">Review</a>@endif</div>
        <div><div class="kpi-value">{{ number_format($stats['pending_jobs']) }}</div><div class="kpi-label">Pending Approvals</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl-3"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-file-earmark-person"></i></div>{!! $deltaBadge($deltas['applications']) !!}</div>
        <div><div class="kpi-value">{{ number_format($stats['applications']) }}</div><div class="kpi-label">Applications</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl-3"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon" style="background:rgba(113,56,237,.12);color:var(--secondary)"><i class="bi bi-patch-check"></i></div></div>
        <div><div class="kpi-value">{{ number_format($stats['placements']) }}</div><div class="kpi-label">Offers Made</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl-3"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon bg-info-subtle text-info"><i class="bi bi-arrow-repeat"></i></div></div>
        <div><div class="kpi-value">{{ number_format($stats['active_subs']) }}</div><div class="kpi-label">Active Subscriptions</div></div>
    </div></div>
    <div class="col-6 col-md-4 col-xl-3"><div class="kpi-card">
        <div class="kpi-top"><div class="kpi-icon" style="background:rgba(19,184,166,.12);color:#0D9488"><i class="bi bi-cash-stack"></i></div>{!! $deltaBadge($deltas['revenue']) !!}</div>
        <div><div class="kpi-value">₹{{ number_format($stats['revenue'], 0) }}</div><div class="kpi-label">Revenue · ₹{{ number_format($stats['revenue_month'], 0) }} this month</div></div>
    </div></div>
</div>

{{-- Pending actions --}}
@if(array_sum($pending) > 0)
<div class="mb-4">
    <div class="fs-13 fw-bold text-muted-2 text-uppercase mb-2" style="letter-spacing:.06em"><i class="bi bi-exclamation-triangle me-1 text-warning"></i>Needs Attention</div>
    <div class="row g-2">
        <div class="col-6 col-md-4 col-xl"><a href="{{ route('admin.jobs.index', ['status' => 'pending']) }}" class="pending-chip text-decoration-none"><span class="pc-count">{{ $pending['jobs'] }}</span><span class="pc-label">Jobs awaiting review</span></a></div>
        <div class="col-6 col-md-4 col-xl"><a href="{{ route('admin.companies.index', ['verification' => 'pending']) }}" class="pending-chip text-decoration-none"><span class="pc-count">{{ $pending['companies'] }}</span><span class="pc-label">Company verifications</span></a></div>
        <div class="col-6 col-md-4 col-xl"><a href="{{ route('admin.support.tickets') }}" class="pending-chip text-decoration-none"><span class="pc-count">{{ $pending['tickets'] }}</span><span class="pc-label">Open tickets</span></a></div>
        <div class="col-6 col-md-4 col-xl"><a href="{{ route('admin.reports.users') }}" class="pending-chip text-decoration-none"><span class="pc-count">{{ $pending['reports'] }}</span><span class="pc-label">Pending reports</span></a></div>
        <div class="col-6 col-md-4 col-xl"><a href="{{ route('admin.cms.enquiries.index') }}" class="pending-chip text-decoration-none"><span class="pc-count">{{ $pending['enquiries'] }}</span><span class="pc-label">New enquiries</span></a></div>
    </div>
</div>
@endif

{{-- Charts --}}
<div class="row g-4 mb-4">
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Registrations & Applications</h6>
            <div class="d-flex gap-3 small">
                <span><i class="bi bi-circle-fill text-primary me-1"></i>Users</span>
                <span><i class="bi bi-circle-fill text-success me-1"></i>Applications</span>
            </div>
        </div>
        <div class="card-body"><canvas id="growthChart" height="110"></canvas></div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Jobs & Revenue</h6>
            <div class="d-flex gap-3 small">
                <span><i class="bi bi-circle-fill text-warning me-1"></i>Jobs</span>
                <span><i class="bi bi-circle-fill text-info me-1"></i>Revenue</span>
            </div>
        </div>
        <div class="card-body"><canvas id="revenueChart" height="110"></canvas></div>
    </div></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        {{-- Recent users --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center"><h6 class="mb-0">Recent Users</h6><a href="{{ route('admin.users.index') }}" class="small">View all</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>User</th><th>Type</th><th>Status</th><th>Joined</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @forelse($recentUsers as $u)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-sm avatar-initials">{{ strtoupper(substr($u->name, 0, 1)) }}</span>
                                    <div><div class="cell-main">{{ $u->name }}</div><div class="cell-sub">{{ $u->email }}</div></div>
                                </div>
                            </td>
                            <td><span class="badge badge-soft-secondary text-capitalize">{{ $u->user_type }}</span></td>
                            <td><span class="status-badge status-{{ $u->status }}">{{ ucfirst($u->status) }}</span></td>
                            <td class="text-muted fs-13">{{ $u->created_at->format('M d, Y') }}</td>
                            <td class="text-end"><a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-soft" title="View"><i class="bi bi-eye"></i></a></td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No users yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Recent jobs --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center"><h6 class="mb-0">Recent Jobs</h6><a href="{{ route('admin.jobs.index') }}" class="small">View all</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Job</th><th>Company</th><th>Status</th><th>Posted</th></tr></thead>
                    <tbody>
                        @forelse($recentJobs as $job)
                        <tr>
                            <td><a href="{{ route('admin.jobs.show', $job) }}" class="cell-main text-decoration-none">{{ Str::limit($job->title, 42) }}</a></td>
                            <td class="cell-sub">{{ $job->company->name ?? '—' }}</td>
                            <td><span class="status-badge status-{{ $job->status }}">{{ ucfirst($job->status) }}</span></td>
                            <td class="text-muted fs-13">{{ $job->created_at->format('M d, Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No jobs posted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        {{-- Recent payments --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center"><h6 class="mb-0">Recent Payments</h6><a href="{{ route('admin.payments.index') }}" class="small">View all</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Transaction</th><th>Customer</th><th>Amount</th><th></th></tr></thead>
                    <tbody>
                        @forelse($recentPayments as $p)
                        <tr>
                            <td>
                                <div class="txn-id">{{ data_get($p->meta, 'transaction_id') ?? $p->gateway_payment_id ?? 'PAY-'.$p->id }}</div>
                                <div class="cell-sub text-capitalize">{{ $p->gateway ?? 'manual' }} · {{ $p->paid_at?->format('M d, Y') }}</div>
                            </td>
                            <td class="cell-main">{{ Str::limit($p->user->name ?? 'Unknown', 18) }}</td>
                            <td class="fw-bold">₹{{ number_format($p->amount, 2) }}</td>
                            <td class="text-end"><a href="{{ route('admin.payments.show', $p) }}" class="btn btn-sm btn-soft" title="View"><i class="bi bi-eye"></i></a></td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Quick actions --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Quick Actions</h6></div>
            <div class="card-body">
                <div class="qa-grid">
                    <a href="{{ route('admin.users.index') }}" class="qa-tile"><i class="bi bi-people"></i>Manage Users</a>
                    <a href="{{ route('admin.employers.index') }}" class="qa-tile"><i class="bi bi-person-badge"></i>Employers</a>
                    <a href="{{ route('admin.jobs.index', ['status' => 'pending']) }}" class="qa-tile"><i class="bi bi-briefcase"></i>Review Jobs</a>
                    <a href="{{ route('admin.applications.index') }}" class="qa-tile"><i class="bi bi-file-earmark-text"></i>Applications</a>
                    <a href="{{ route('admin.cms.banners.index') }}" class="qa-tile"><i class="bi bi-images"></i>Banners</a>
                    <a href="{{ route('admin.subscriptions.index') }}" class="qa-tile"><i class="bi bi-arrow-repeat"></i>Subscriptions</a>
                    <a href="{{ route('admin.roles.index') }}" class="qa-tile"><i class="bi bi-shield-lock"></i>Roles</a>
                    <a href="{{ route('admin.settings.index') }}" class="qa-tile"><i class="bi bi-gear"></i>Settings</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.Chart === 'undefined') return;
    var growthChart = null, revenueChart = null, rangeSel = document.getElementById('chartRange');

    function loadCharts(days) {
        fetch('{{ route('admin.dashboard.chart-data') }}?days=' + days, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.success || !res.data) return;
                var labels = res.data.labels, s = res.data.series;
                var gCtx = document.getElementById('growthChart');
                var rCtx = document.getElementById('revenueChart');
                if (growthChart) { growthChart.destroy(); growthChart = null; }
                if (revenueChart) { revenueChart.destroy(); revenueChart = null; }
                if (gCtx) {
                    growthChart = new Chart(gCtx, {
                        type: 'line',
                        data: { labels: labels, datasets: [
                            { label: 'Users', data: s.users, borderColor: '#7138e8', backgroundColor: 'rgba(113,56,232,.08)', fill: true, tension: .35, pointRadius: 0 },
                            { label: 'Applications', data: s.applications, borderColor: '#22c55e', backgroundColor: 'rgba(34,197,94,.06)', fill: true, tension: .35, pointRadius: 0 }
                        ]},
                        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
                    });
                }
                if (rCtx) {
                    revenueChart = new Chart(rCtx, {
                        data: { labels: labels, datasets: [
                            { type: 'bar', label: 'Jobs', data: s.jobs, backgroundColor: 'rgba(245,158,11,.55)', borderRadius: 4 },
                            { type: 'line', label: 'Revenue', data: s.revenue, borderColor: '#0ea5e9', backgroundColor: '#0ea5e9', tension: .35, pointRadius: 0, yAxisID: 'y1' }
                        ]},
                        options: {
                            responsive: true, plugins: { legend: { display: false } },
                            scales: {
                                y: { beginAtZero: true, ticks: { precision: 0 } },
                                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
                            }
                        }
                    });
                }
            })
            .catch(function () { /* charts are optional */ });
    }

    loadCharts(rangeSel ? rangeSel.value : 30);
    if (rangeSel) rangeSel.addEventListener('change', function () { loadCharts(this.value); });
    var refreshBtn = document.getElementById('chartRefresh');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            var icon = refreshBtn.querySelector('i');
            icon.classList.add('icon-spin');
            refreshBtn.disabled = true;
            loadCharts(rangeSel ? rangeSel.value : 30);
            setTimeout(function () { icon.classList.remove('icon-spin'); refreshBtn.disabled = false; }, 800);
        });
    }
});
</script>
@endpush
