@extends('layouts.dashboard')
@section('title', 'Subscriptions')
@section('page_title', 'Subscriptions')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.subscriptions.index') }}">Billing</a></li>
    <li class="breadcrumb-item active">Subscriptions</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Subscriptions</h4>
        <p class="text-muted mb-0">{{ $subscriptions->total() }} subscription(s)</p>
    </div>
</div>

{{-- Status chips --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.subscriptions.index') }}" class="badge {{ !request('status') ? 'bg-primary' : 'badge-soft-secondary text-decoration-none' }} fs-6">All</a>
    @foreach($counts as $status => $count)
    <a href="{{ route('admin.subscriptions.index', array_merge(request()->except('status', 'page'), ['status' => $status])) }}"
       class="badge {{ request('status') === $status ? 'bg-primary' : 'badge-soft-secondary text-decoration-none' }} fs-6 text-capitalize">
        {{ str_replace('_', ' ', $status) }} ({{ $count }})
    </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body">
    <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control" placeholder="User name or email" value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Plan</label>
            <select name="plan" class="form-select">
                <option value="">All plans</option>
                @foreach($plans as $plan)
                <option value="{{ $plan->id }}" {{ (string) request('plan') === (string) $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['active', 'trialing', 'cancelled', 'expired', 'past_due'] as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
            <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Plan</th>
                    <th>Status</th>
                    <th>Starts</th>
                    <th>Trial Ends</th>
                    <th>Ends</th>
                    <th>Amount Paid</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subscriptions as $sub)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $sub->user?->name ?? '—' }}</div>
                        <div class="text-muted small">{{ $sub->user?->email }}</div>
                    </td>
                    <td>
                        {{ $sub->plan?->name ?? '—' }}
                        <div class="text-muted small">{{ $sub->plan?->target ? ucfirst($sub->plan->target) : '' }}</div>
                    </td>
                    <td><span class="status-badge status-{{ $sub->status }}">{{ ucfirst(str_replace('_', ' ', $sub->status)) }}</span></td>
                    <td class="small">{{ $sub->starts_at?->format('d M Y') ?? '—' }}</td>
                    <td class="small">{{ $sub->trial_ends_at?->format('d M Y') ?? '—' }}</td>
                    <td class="small">{{ $sub->ends_at?->format('d M Y') ?? '—' }}
                        @if($sub->ends_at && $sub->ends_at->isPast() && in_array($sub->status, ['active','trialing']))
                        <div class="text-danger xsmall">expired</div>@endif
                    </td>
                    <td class="fw-semibold">{{ $sub->plan?->currency === 'INR' || !$sub->plan?->currency ? '₹' : $sub->plan->currency }}{{ number_format($sub->amount_paid ?? 0, 2) }}</td>
                    <td>
                        @if($sub->payment)
                        <a href="{{ route('admin.payments.show', $sub->payment) }}" class="small text-decoration-none">#{{ $sub->payment->id }}</a>
                        <span class="status-badge status-{{ $sub->payment->status }} ms-1">{{ ucfirst($sub->payment->status) }}</span>
                        @else<span class="text-muted small">—</span>@endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-5">
                    <i class="bi bi-card-list fs-2 d-block mb-2"></i>No subscriptions found matching your filters.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($subscriptions->hasPages())
    <div class="card-footer">{{ $subscriptions->links() }}</div>
    @endif
</div>
@endsection
