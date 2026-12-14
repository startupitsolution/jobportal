@extends('layouts.dashboard')
@section('title', 'Invoice ' . $invoice->invoice_number)
@section('page_title', 'Invoice ' . $invoice->invoice_number)
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.invoices.index') }}">Invoices</a></li>
    <li class="breadcrumb-item active">{{ $invoice->invoice_number }}</li>
@endsection

@push('styles')
<style>
@media print {
    .sidebar, .topbar, .no-print, .breadcrumb { display: none !important; }
    .main-content { margin: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: #fff !important; }
}
.invoice-box { max-width: 800px; margin: 0 auto; }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to invoices</a>
    <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Print Invoice</button>
</div>

<div class="invoice-box">
    <div class="card"><div class="card-body">
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-start mb-4 pb-3 border-bottom">
            <div>
                <h4 class="mb-1 fw-bold">{{ \App\Models\Setting::get('site_name', 'JobPortal') }}</h4>
                <div class="text-muted small">
                    @php $siteEmail = \App\Models\Setting::get('site_email'); $sitePhone = \App\Models\Setting::get('site_phone'); @endphp
                    @if($siteEmail){{ $siteEmail }}<br>@endif
                    @if($sitePhone){{ $sitePhone }}@endif
                </div>
            </div>
            <div class="text-end">
                <h5 class="mb-1">INVOICE</h5>
                <div class="fw-semibold">{{ $invoice->invoice_number }}</div>
                <div class="text-muted small">Issued {{ $invoice->issued_at?->format('d M Y') ?? $invoice->created_at->format('d M Y') }}</div>
                <span class="status-badge status-{{ $invoice->status }} mt-1 d-inline-block">{{ ucfirst($invoice->status) }}</span>
            </div>
        </div>

        {{-- Bill to / payment --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="text-muted small mb-1">Billed To</div>
                <div class="fw-semibold">{{ $invoice->user?->name ?? '—' }}</div>
                <div class="text-muted small">{{ $invoice->user?->email }}</div>
                @if($invoice->user?->phone)<div class="text-muted small">{{ $invoice->user->phone }}</div>@endif
            </div>
            <div class="col-md-6 text-md-end">
                <div class="text-muted small mb-1">Payment</div>
                @if($invoice->payment)
                <div class="small">Status: <span class="status-badge status-{{ $invoice->payment->status }}">{{ ucfirst($invoice->payment->status) }}</span></div>
                <div class="text-muted small">Gateway: {{ ucfirst($invoice->payment->gateway) }}</div>
                @if($invoice->payment->gateway_payment_id)<div class="text-muted small">Ref: {{ $invoice->payment->gateway_payment_id }}</div>@endif
                @if($invoice->payment->paid_at)<div class="text-muted small">Paid: {{ $invoice->payment->paid_at->format('d M Y') }}</div>@endif
                @else
                <div class="text-muted small">No payment linked</div>
                @endif
            </div>
        </div>

        {{-- Items --}}
        <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light">
                <tr><th>Description</th><th class="text-center" style="width:80px">Qty</th><th class="text-end" style="width:140px">Unit Price</th><th class="text-end" style="width:140px">Amount</th></tr>
            </thead>
            <tbody>
                @forelse($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-end">{{ $invoice->currency === 'INR' ? '₹' : $invoice->currency }}{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-end">{{ $invoice->currency === 'INR' ? '₹' : $invoice->currency }}{{ number_format($item->total, 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Subscription payment — {{ $invoice->invoice_number }}</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        {{-- Totals --}}
        <div class="row mt-3">
            <div class="col-md-5 ms-auto">
                <table class="table table-sm mb-0">
                    <tr><td class="text-muted">Subtotal</td><td class="text-end">{{ $invoice->currency === 'INR' ? '₹' : $invoice->currency }}{{ number_format($invoice->subtotal, 2) }}</td></tr>
                    @if($invoice->discount > 0)<tr><td class="text-muted">Discount</td><td class="text-end text-success">-{{ $invoice->currency === 'INR' ? '₹' : $invoice->currency }}{{ number_format($invoice->discount, 2) }}</td></tr>@endif
                    @if($invoice->tax > 0)<tr><td class="text-muted">Tax</td><td class="text-end">{{ $invoice->currency === 'INR' ? '₹' : $invoice->currency }}{{ number_format($invoice->tax, 2) }}</td></tr>@endif
                    <tr class="fw-bold border-top"><td>Total</td><td class="text-end">{{ $invoice->currency === 'INR' ? '₹' : $invoice->currency }}{{ number_format($invoice->total, 2) }}</td></tr>
                </table>
            </div>
        </div>

        <div class="text-center text-muted xsmall mt-4 pt-3 border-top">
            Thank you for your business. This is a computer-generated invoice.
        </div>
    </div></div>
</div>
@endsection
