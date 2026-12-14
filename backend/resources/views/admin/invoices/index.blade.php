@extends('layouts.dashboard')
@section('title', 'Invoices')
@section('page_title', 'Invoices')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.invoices.index') }}">Billing</a></li>
    <li class="breadcrumb-item active">Invoices</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Invoices</h4>
        <p class="text-muted mb-0">{{ $invoices->total() }} invoice(s)</p>
    </div>
</div>

{{-- Status chips --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.invoices.index') }}" class="badge {{ !request('status') ? 'bg-primary' : 'badge-soft-secondary text-decoration-none' }} fs-6">All</a>
    @foreach($counts as $status => $count)
    <a href="{{ route('admin.invoices.index', array_merge(request()->except('status', 'page'), ['status' => $status])) }}"
       class="badge {{ request('status') === $status ? 'bg-primary' : 'badge-soft-secondary text-decoration-none' }} fs-6 text-capitalize">
        {{ $status }} ({{ $count }})
    </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body">
    <form method="GET" action="{{ route('admin.invoices.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Invoice number or user name/email" value="{{ request('q') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['paid', 'pending', 'unpaid', 'cancelled', 'refunded'] as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
            <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>User</th>
                    <th class="text-end">Amount</th>
                    <th>Status</th>
                    <th>Issued</th>
                    <th>Payment</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                <tr>
                    <td class="fw-semibold">{{ $invoice->invoice_number }}</td>
                    <td>
                        <div class="fw-semibold">{{ $invoice->user?->name ?? '—' }}</div>
                        <div class="text-muted small">{{ $invoice->user?->email }}</div>
                    </td>
                    <td class="text-end fw-semibold">{{ $invoice->currency === 'INR' ? '₹' : $invoice->currency }}{{ number_format($invoice->total, 2) }}</td>
                    <td><span class="status-badge status-{{ $invoice->status }}">{{ ucfirst($invoice->status) }}</span></td>
                    <td class="small text-muted">{{ $invoice->issued_at?->format('d M Y') ?? $invoice->created_at->format('d M Y') }}</td>
                    <td>
                        @if($invoice->payment)
                        <a href="{{ route('admin.payments.show', $invoice->payment) }}" class="small text-decoration-none">#{{ $invoice->payment->id }}</a>
                        <span class="status-badge status-{{ $invoice->payment->status }} ms-1">{{ ucfirst($invoice->payment->status) }}</span>
                        @else<span class="text-muted small">—</span>@endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admin.invoices.show', $invoice) }}" class="icon-btn" title="View / Print"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-5">
                    <i class="bi bi-receipt fs-2 d-block mb-2"></i>No invoices found matching your filters.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($invoices->hasPages())
    <div class="card-footer">{{ $invoices->links() }}</div>
    @endif
</div>
@endsection
