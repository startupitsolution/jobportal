@extends('layouts.dashboard')
@section('title', 'Revenue')
@section('page_title', 'Revenue')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.revenue.index') }}">Billing</a></li>
    <li class="breadcrumb-item active">Revenue</li>
@endsection

@php $cur = \App\Models\Setting::get('default_currency', 'INR'); $sym = $cur === 'INR' ? '₹' : $cur; @endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Revenue</h4>
        <p class="text-muted mb-0">Last 12 months overview</p>
    </div>
</div>

{{-- KPI cards --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="kpi-card kpi-green">
            <div class="kpi-icon"><i class="bi bi-cash-stack"></i></div>
            <div><div class="kpi-value">{{ $sym }}{{ number_format($stats['total'], 2) }}</div><div class="kpi-label">Total Revenue</div></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="kpi-card kpi-blue">
            <div class="kpi-icon"><i class="bi bi-calendar-month"></i></div>
            <div><div class="kpi-value">{{ $sym }}{{ number_format($stats['this_month'], 2) }}</div><div class="kpi-label">This Month</div></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="kpi-card kpi-teal">
            <div class="kpi-icon"><i class="bi bi-calendar-day"></i></div>
            <div><div class="kpi-value">{{ $sym }}{{ number_format($stats['today'], 2) }}</div><div class="kpi-label">Today</div></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="kpi-card kpi-purple">
            <div class="kpi-icon"><i class="bi bi-credit-card-2-front"></i></div>
            <div><div class="kpi-value">{{ $stats['payments_count'] }}</div><div class="kpi-label">Successful Payments</div></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="kpi-card kpi-amber">
            <div class="kpi-icon"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="kpi-value">{{ $sym }}{{ number_format($stats['pending_amount'], 2) }}</div><div class="kpi-label">Pending Amount</div></div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="kpi-card kpi-red">
            <div class="kpi-icon"><i class="bi bi-arrow-counterclockwise"></i></div>
            <div><div class="kpi-value">{{ $sym }}{{ number_format($stats['refunded_amount'], 2) }}</div><div class="kpi-label">Refunded Amount</div></div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Monthly chart --}}
    <div class="col-lg-8">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title mb-3">Monthly Revenue (12 months)</h6>
            <div style="height:320px"><canvas id="revenueChart"></canvas></div>
        </div></div>
    </div>

    {{-- By gateway --}}
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title mb-3">By Gateway</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Gateway</th><th class="text-end">Payments</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @forelse($byGateway as $row)
                        <tr>
                            <td class="text-capitalize">{{ $row->gateway }}</td>
                            <td class="text-end">{{ $row->payments_count }}</td>
                            <td class="text-end fw-semibold">{{ $sym }}{{ number_format($row->total, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted small py-3">No successful payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>

<div class="row g-4 mt-0">
    {{-- By plan --}}
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title mb-3">By Plan</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Plan</th><th class="text-end">Subscriptions</th><th class="text-end">Revenue</th></tr></thead>
                    <tbody>
                        @forelse($byPlan as $row)
                        <tr>
                            <td>{{ $row->plan_name }}</td>
                            <td class="text-end">{{ $row->subscriptions_count }}</td>
                            <td class="text-end fw-semibold">{{ $sym }}{{ number_format($row->total, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted small py-3">No plan revenue yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>

    {{-- By status --}}
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title mb-3">By Payment Status</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Status</th><th class="text-end">Payments</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($byStatus as $row)
                        <tr>
                            <td><span class="status-badge status-{{ $row->status }}">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span></td>
                            <td class="text-end">{{ $row->payments_count }}</td>
                            <td class="text-end fw-semibold">{{ $sym }}{{ number_format($row->total, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted small py-3">No payments recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    const monthly = @js($monthly);
    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: monthly.map(m => m.label),
            datasets: [{
                label: 'Revenue',
                data: monthly.map(m => m.total),
                borderColor: '#3165EF',
                backgroundColor: 'rgba(49,101,239,.08)',
                fill: true,
                tension: 0.3,
                pointRadius: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => '{{ $sym }}' + v.toLocaleString() } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
