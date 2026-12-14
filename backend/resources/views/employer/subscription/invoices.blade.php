@extends('layouts.dashboard')
@section('title', 'Invoices')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Invoices')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.subscription.index') }}">Subscription</a></li>
<li class="breadcrumb-item active">Invoices</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Invoices</h4>
        <p class="text-muted mb-0">Your billing history</p>
    </div>
    <a href="{{ route('employer.subscription.index') }}" class="btn btn-outline-primary"><i class="bi bi-gem me-1"></i>Manage Subscription</a>
</div>

<div class="card"><div class="card-body p-0">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Invoice #</th><th>Date</th><th>Amount</th><th>Status</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                <tr>
                    <td class="fw-semibold">{{ $invoice->invoice_number }}</td>
                    <td class="text-muted">{{ $invoice->issued_at?->format('d M Y') ?? $invoice->created_at->format('d M Y') }}</td>
                    <td>{{ $invoice->currency === 'INR' ? '₹' : $invoice->currency }}{{ number_format($invoice->total, 2) }}</td>
                    <td><span class="status-badge status-{{ $invoice->status }}"><i class="bi bi-{{ $invoice->status === 'paid' ? 'check-circle' : ($invoice->status === 'pending' ? 'clock' : 'x-circle') }}"></i> {{ ucfirst($invoice->status) }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('employer.invoices.show', $invoice) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i>View</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5"><div class="empty-state py-4"><i class="bi bi-receipt"></i><p class="small mb-2">No invoices yet.</p><a href="{{ route('employer.subscription.index') }}" class="btn btn-outline-primary btn-sm">View Plans</a></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div></div>
<div class="mt-3">{{ $invoices->links() }}</div>
@endsection
