@extends('layouts.dashboard')
@section('title', 'Payment History')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Payment History')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Payments</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Payment History</h4>
        <p class="text-muted mb-0">All your subscription payments and invoices.</p>
    </div>
    <a href="{{ route('candidate.subscription.index') }}" class="btn btn-outline-primary"><i class="bi bi-credit-card me-1"></i>My Subscription</a>
</div>

<div class="card"><div class="card-body p-0">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Gateway</th>
                    <th>Status</th>
                    <th class="text-end">Amount</th>
                    <th>Invoice</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $p)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ ($p->paid_at ?? $p->created_at)->format('d M Y') }}</div>
                        <div class="text-muted xsmall">{{ ($p->paid_at ?? $p->created_at)->format('h:i A') }}</div>
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $p->plan?->name ?? 'Payment' }}</div>
                        <div class="text-muted xsmall text-truncate" style="max-width:220px">{{ $p->invoice?->invoice_number ?? '' }}</div>
                    </td>
                    <td class="text-capitalize">{{ $p->gateway ?? '-' }}</td>
                    <td><span class="status-badge status-{{ $p->status }}"><i class="bi {{ $p->status === 'paid' ? 'bi-check-circle' : ($p->status === 'failed' || $p->status === 'refunded' ? 'bi-x-circle' : 'bi-clock') }}"></i>{{ ucfirst($p->status) }}</span></td>
                    <td class="text-end fw-semibold">{{ $p->currency === 'INR' ? 'Rs.' : $p->currency . ' ' }}{{ number_format($p->amount, 2) }}</td>
                    <td>@if($p->invoice)<span class="text-muted small">{{ $p->invoice->invoice_number }}</span>@else<span class="text-muted xsmall">—</span>@endif</td>
                </tr>
                @empty
                <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-receipt"></i><p class="mb-0">No payments yet.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div></div>
<div class="mt-3 d-flex justify-content-center">{{ $payments->links() }}</div>
@endsection
