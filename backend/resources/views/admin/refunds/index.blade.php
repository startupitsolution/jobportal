@extends('layouts.dashboard')
@section('title', 'Refunds')
@section('page_title', 'Refunds')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.refunds.index') }}">Billing</a></li>
    <li class="breadcrumb-item active">Refunds</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Refunds</h4>
        <p class="text-muted mb-0">{{ $refunds->total() }} refund request(s)</p>
    </div>
</div>

{{-- Status chips --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.refunds.index') }}" class="badge {{ !request('status') ? 'bg-primary' : 'badge-soft-secondary text-decoration-none' }} fs-6">All</a>
    @foreach($counts as $status => $count)
    <a href="{{ route('admin.refunds.index', array_merge(request()->except('status', 'page'), ['status' => $status])) }}"
       class="badge {{ request('status') === $status ? 'bg-primary' : 'badge-soft-secondary text-decoration-none' }} fs-6 text-capitalize">
        {{ $status }} ({{ $count }})
    </a>
    @endforeach
</div>

{{-- Filter --}}
<div class="card mb-4"><div class="card-body">
    <form method="GET" action="{{ route('admin.refunds.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['pending', 'approved', 'processed', 'rejected'] as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
            <a href="{{ route('admin.refunds.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Refund</th>
                    <th>Payment</th>
                    <th>User</th>
                    <th class="text-end">Amount</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Requested</th>
                    <th>Processed</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($refunds as $refund)
                <tr>
                    <td class="fw-semibold">#{{ $refund->id }}</td>
                    <td>
                        @if($refund->payment)
                        <a href="{{ route('admin.payments.show', $refund->payment) }}" class="text-decoration-none small">#{{ $refund->payment->id }}</a>
                        <div class="text-muted xsmall font-monospace">{{ $refund->payment->gateway_payment_id ?? $refund->payment->gateway_order_id ?? '' }}</div>
                        @else<span class="text-muted small">—</span>@endif
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $refund->payment?->user?->name ?? '—' }}</div>
                        <div class="text-muted small">{{ $refund->payment?->user?->email }}</div>
                    </td>
                    <td class="text-end fw-semibold">{{ $refund->payment ? ($refund->payment->currency === 'INR' ? '₹' : $refund->payment->currency) : '₹' }}{{ number_format($refund->amount, 2) }}</td>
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
                                <option value="processed" selected>Processed</option>
                                <option value="rejected">Reject</option>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" title="Update status"><i class="bi bi-check2"></i></button>
                        </form>
                        @else<span class="text-muted small">—</span>@endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-muted py-5">
                    <i class="bi bi-arrow-counterclockwise fs-2 d-block mb-2"></i>No refunds found matching your filters.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($refunds->hasPages())
    <div class="card-footer">{{ $refunds->links() }}</div>
    @endif
</div>
@endsection
