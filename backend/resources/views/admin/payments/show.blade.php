@extends('layouts.dashboard')
@section('title', 'Payment #' . $payment->id)
@section('page_title', 'Payment Details')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.payments.index') }}">Payments</a></li>
    <li class="breadcrumb-item active">#{{ $payment->id }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Payment #{{ $payment->id }}</h4>
    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Payment details --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h6 class="card-title mb-0">Payment Details</h6>
                <span class="status-badge status-{{ $payment->status }} fs-6">{{ ucfirst($payment->status) }}</span>
            </div>
            <div class="row g-3">
                <div class="col-md-4"><div class="text-muted small">Amount</div><div class="fw-bold fs-5">{{ $payment->currency === 'INR' ? '₹' : $payment->currency }}{{ number_format($payment->amount, 2) }}</div></div>
                <div class="col-md-4"><div class="text-muted small">Gateway</div><div class="text-capitalize fw-semibold">{{ $payment->gateway }}</div></div>
                <div class="col-md-4"><div class="text-muted small">Paid At</div><div>{{ $payment->paid_at?->format('d M Y, h:i A') ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Gateway Order ID</div><div class="font-monospace small">{{ $payment->gateway_order_id ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Gateway Payment ID</div><div class="font-monospace small">{{ $payment->gateway_payment_id ?? '—' }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Created</div><div>{{ $payment->created_at->format('d M Y, h:i A') }}</div></div>
                <div class="col-md-6"><div class="text-muted small">Payable</div><div>{{ $payment->payable_type ? class_basename($payment->payable_type) . ' #' . $payment->payable_id : '—' }}</div></div>
                @if($payment->tax_amount > 0 || $payment->discount_amount > 0)
                <div class="col-md-4"><div class="text-muted small">Tax</div><div>{{ $payment->currency === 'INR' ? '₹' : $payment->currency }}{{ number_format($payment->tax_amount, 2) }}</div></div>
                <div class="col-md-4"><div class="text-muted small">Discount</div><div class="text-success">-{{ $payment->currency === 'INR' ? '₹' : $payment->currency }}{{ number_format($payment->discount_amount, 2) }}</div></div>
                @endif
                @if($payment->meta)
                <div class="col-12"><div class="text-muted small">Metadata</div><pre class="bg-light p-2 rounded small mb-0">{{ is_string($payment->meta) ? $payment->meta : json_encode($payment->meta, JSON_PRETTY_PRINT) }}</pre></div>
                @endif
            </div>
        </div></div>

        {{-- Linked invoice --}}
        @if($payment->invoice)
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title mb-3">Invoice</h6>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <a href="{{ route('admin.invoices.show', $payment->invoice) }}" class="fw-semibold text-decoration-none">{{ $payment->invoice->invoice_number }}</a>
                    <div class="text-muted small">Issued {{ $payment->invoice->issued_at?->format('d M Y') }} · Total {{ $payment->invoice->currency === 'INR' ? '₹' : $payment->invoice->currency }}{{ number_format($payment->invoice->total, 2) }}</div>
                </div>
                <span class="status-badge status-{{ $payment->invoice->status }}">{{ ucfirst($payment->invoice->status) }}</span>
            </div>
        </div></div>
        @endif

        {{-- Refunds --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title mb-3">Refunds</h6>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>ID</th><th class="text-end">Amount</th><th>Reason</th><th>Status</th><th>Requested By</th><th>Processed</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @forelse($payment->refunds as $refund)
                        <tr>
                            <td class="fw-semibold">#{{ $refund->id }}</td>
                            <td class="text-end">{{ $payment->currency === 'INR' ? '₹' : $payment->currency }}{{ number_format($refund->amount, 2) }}</td>
                            <td class="small">{{ $refund->reason ?? '—' }}</td>
                            <td><span class="status-badge status-{{ $refund->status }}">{{ ucfirst($refund->status) }}</span></td>
                            <td class="small">{{ $refund->requestedBy?->name ?? '—' }}<div class="text-muted xsmall">{{ $refund->created_at->format('d M Y') }}</div></td>
                            <td class="small">{{ $refund->processedBy?->name ?? '—' }}<div class="text-muted xsmall">{{ $refund->processed_at?->format('d M Y, h:i A') }}</div></td>
                            <td class="text-end">
                                @if(!in_array($refund->status, ['processed', 'rejected']))
                                <form method="POST" action="{{ route('admin.refunds.process', $refund) }}" class="d-flex gap-1 justify-content-end">
                                    @csrf
                                    <select name="status" class="form-select form-select-sm" style="width:auto">
                                        <option value="approved">Approve</option>
                                        <option value="processed" selected>Mark Processed</option>
                                        <option value="rejected">Reject</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary">Save</button>
                                </form>
                                @else<span class="text-muted small">—</span>@endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No refunds for this payment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>

    <div class="col-lg-4">
        {{-- User --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title mb-3">Customer</h6>
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="candidate-avatar sm">{{ strtoupper(substr($payment->user?->name ?? 'U', 0, 1)) }}</div>
                <div>
                    <div class="fw-semibold">{{ $payment->user?->name ?? '—' }}</div>
                    <div class="text-muted small">{{ $payment->user?->email }}</div>
                </div>
            </div>
            @if($payment->coupon)
            <div class="text-muted small mt-2">Coupon: <span class="font-monospace">{{ $payment->coupon->code }}</span> ({{ $payment->coupon->type === 'percentage' ? $payment->coupon->value . '%' : 'flat' }})</div>
            @endif
            @if($payment->user)
            <a href="{{ route('admin.users.show', $payment->user) }}" class="btn btn-sm btn-outline-secondary mt-3">View User</a>
            @endif
        </div></div>

        {{-- Webhooks (gateway-level logs) --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title mb-1">Gateway Webhooks</h6>
            <p class="text-muted small">Recent {{ $payment->gateway }} webhook events (gateway-level logs, not specific to this payment).</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Event</th><th>Verified</th><th>Processed</th><th>At</th></tr></thead>
                    <tbody>
                        @forelse($webhooks as $hook)
                        <tr>
                            <td class="small font-monospace">{{ $hook->event_type ?? '—' }}<div class="text-muted xsmall">{{ $hook->event_id ?? '' }}</div></td>
                            <td>@if($hook->signature_valid)<i class="bi bi-check-circle-fill text-success"></i>@else<i class="bi bi-x-circle-fill text-danger"></i>@endif</td>
                            <td>@if($hook->processed)<i class="bi bi-check-circle-fill text-success"></i>@else<i class="bi bi-clock text-muted"></i>@endif</td>
                            <td class="small text-muted">{{ $hook->created_at->format('d M, h:i A') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted small py-3">No webhook events recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
@endsection
