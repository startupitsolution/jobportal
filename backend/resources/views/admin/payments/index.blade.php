@extends('layouts.dashboard')
@section('title', 'Payments')
@section('page_title', 'Payments')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.payments.index') }}">Billing</a></li>
    <li class="breadcrumb-item active">Payments</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Payments</h4>
        <p class="text-muted mb-0">{{ $payments->total() }} payment(s)</p>
    </div>
    <a href="{{ route('admin.revenue.index') }}" class="btn btn-outline-primary"><i class="bi bi-graph-up me-1"></i>Revenue Report</a>
</div>

{{-- KPI row --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="kpi-card kpi-green">
            <div class="kpi-icon"><i class="bi bi-cash-stack"></i></div>
            <div><div class="kpi-value">₹{{ number_format($revenue, 2) }}</div><div class="kpi-label">Successful Revenue</div></div>
        </div>
    </div>
    @foreach($counts as $status => $count)
    <div class="col-md-3 col-6">
        <div class="kpi-card {{ $status === 'success' ? 'kpi-green' : ($status === 'failed' ? 'kpi-red' : ($status === 'refunded' ? 'kpi-amber' : 'kpi-blue')) }}">
            <div class="kpi-icon"><i class="bi bi-credit-card"></i></div>
            <div><div class="kpi-value">{{ $count }}</div><div class="kpi-label text-capitalize">{{ str_replace('_', ' ', $status) }}</div></div>
        </div>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body">
    <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Order ID, payment ID or user" value="{{ request('q') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['created', 'pending', 'success', 'failed', 'refunded'] as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Gateway</label>
            <select name="gateway" class="form-select">
                <option value="">All gateways</option>
                <option value="razorpay" {{ request('gateway') === 'razorpay' ? 'selected' : '' }}>Razorpay</option>
                @foreach(\App\Models\Payment::distinct()->pluck('gateway')->filter() as $g)
                    @if($g !== 'razorpay')
                    <option value="{{ $g }}" {{ request('gateway') === $g ? 'selected' : '' }}>{{ ucfirst($g) }}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">From</label>
            <input type="date" name="from" class="form-control" value="{{ request('from') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">To</label>
            <input type="date" name="to" class="form-control" value="{{ request('to') }}">
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
            <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Payment</th>
                    <th>User</th>
                    <th>Gateway</th>
                    <th>Transaction ID</th>
                    <th class="text-end">Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                <tr>
                    <td><a href="{{ route('admin.payments.show', $payment) }}" class="fw-semibold text-decoration-none">#{{ $payment->id }}</a></td>
                    <td>
                        <div class="fw-semibold">{{ $payment->user?->name ?? '—' }}</div>
                        <div class="text-muted small">{{ $payment->user?->email }}</div>
                    </td>
                    <td>
                        <i class="bi bi-{{ $payment->gateway === 'razorpay' ? 'lightning-charge' : 'credit-card' }} me-1 text-muted"></i>
                        <span class="text-capitalize">{{ $payment->gateway }}</span>
                    </td>
                    <td class="small font-monospace">{{ $payment->gateway_payment_id ?? $payment->gateway_order_id ?? '—' }}</td>
                    <td class="text-end fw-semibold">{{ $payment->currency === 'INR' ? '₹' : $payment->currency }}{{ number_format($payment->amount, 2) }}</td>
                    <td><span class="status-badge status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td>
                    <td class="small text-muted">{{ $payment->created_at->format('d M Y, h:i A') }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-5">
                    <i class="bi bi-credit-card fs-2 d-block mb-2"></i>No payments found matching your filters.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($payments->hasPages())
    <div class="card-footer">{{ $payments->links() }}</div>
    @endif
</div>
@endsection
