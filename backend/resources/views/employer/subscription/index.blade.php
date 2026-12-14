@extends('layouts.dashboard')
@section('title', 'Subscription')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Subscription')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Subscription</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Subscription &amp; Billing</h4>
        <p class="text-muted mb-0">Manage your plan, usage and billing.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employer.invoices.index') }}" class="btn btn-outline-primary"><i class="bi bi-receipt me-1"></i>Invoices</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Current plan --}}
        @if($active)
        <div class="card mb-4 border-primary"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="mb-1">{{ $active->plan->name }}</h5>
                    <div class="text-muted small">
                        {{ $active->status === 'trialing' ? 'Trial ends' : 'Renews' }} {{ $active->trial_ends_at?->isFuture() ? $active->trial_ends_at->format('d M Y') : $active->ends_at?->format('d M Y') }}
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-{{ $active->isActive() ? 'success' : 'secondary' }}">{{ ucfirst($active->status) }}</span>
                    <form method="POST" action="{{ route('employer.subscription.cancel', $active) }}" onsubmit="return confirm('Cancel your subscription? It remains active until the end of the current period.')">
                        @csrf
                        <button class="btn btn-sm btn-outline-danger">Cancel Plan</button>
                    </form>
                </div>
            </div>

            @if($active->plan->features->count())
            <h6 class="small text-muted mb-2">Usage this period</h6>
            <div class="row g-3">
                @foreach($active->plan->features as $feature)
                @php
                    $used = (int) ($usage[$feature->feature_key] ?? 0);
                    $limit = $feature->limit_value;
                    $pct = $limit ? min(100, round($used / max($limit, 1) * 100)) : 0;
                @endphp
                <div class="col-md-6">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">{{ $feature->label ?? Str::headline($feature->feature_key) }}</span>
                        <span>{{ $used }}{{ $limit !== null ? ' / ' . $limit : '' }}</span>
                    </div>
                    <div class="progress" style="height:6px">
                        <div class="progress-bar {{ $limit !== null && $used >= $limit ? 'bg-danger' : '' }}" style="width:{{ $limit !== null ? $pct : 100 }}%"></div>
                    </div>
                </div>
                @endforeach
            </div>
            @endif

            <div class="d-flex justify-content-between small text-muted mt-3">
                <span>Amount paid: {{ $active->plan->currency === 'INR' ? '₹' : ($active->plan->currency ?? '₹') }}{{ number_format($active->amount_paid ?? 0, 2) }}</span>
                <span>Started {{ $active->starts_at?->format('d M Y') }}</span>
            </div>
        </div></div>
        @else
        <div class="card mb-4"><div class="card-body">
            <div class="empty-state py-4">
                <i class="bi bi-gem"></i>
                <h6 class="fw-700">No active subscription</h6>
                <p class="text-muted small mb-0" style="max-width:420px;margin-left:auto;margin-right:auto">You're on the free plan. Choose a plan below to unlock more job posts, candidate searches and team seats.</p>
            </div>
        </div></div>
        @endif

        {{-- Plans --}}
        <h5 class="mb-1 fw-800">Available Plans</h5>
        <p class="text-muted small mb-3">Pick the plan that fits your hiring volume.</p>
        <div class="row g-3">
            @forelse($plans as $plan)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 {{ $plan->is_featured ? 'border-primary' : '' }} {{ $active?->subscription_plan_id === $plan->id ? 'border-success' : '' }}">
                    <div class="card-body d-flex flex-column">
                        @if($plan->is_featured)<span class="badge bg-primary mb-2 align-self-start">Popular</span>@endif
                        <h6 class="mb-1">{{ $plan->name }}</h6>
                        @if($plan->description)<p class="text-muted small">{{ $plan->description }}</p>@endif
                        <div class="fs-4 fw-bold mb-1">
                            {{ $plan->currency === 'INR' ? '₹' : $plan->currency }}{{ number_format($plan->price, 0) }}
                            <small class="text-muted fs-6 fw-normal">/ {{ $plan->duration_value }} {{ Str::plural($plan->duration_unit, $plan->duration_value) }}</small>
                        </div>
                        @if($plan->trial_days)<div class="small text-success mb-2">{{ $plan->trial_days }}-day free trial</div>@endif
                        <ul class="list-unstyled small mt-2 mb-3 flex-grow-1">
                            @forelse($plan->features as $feature)
                            <li class="mb-1"><i class="bi bi-check text-success me-1"></i>{{ $feature->label ?? Str::headline($feature->feature_key) }}@if($feature->limit_value !== null) <span class="text-muted">({{ $feature->limit_value === -1 ? 'Unlimited' : $feature->limit_value }})</span>@endif</li>
                            @empty
                            <li class="text-muted">Basic features</li>
                            @endforelse
                        </ul>
                        @if($active?->subscription_plan_id === $plan->id)
                        <button class="btn btn-secondary w-100" disabled><i class="bi bi-check-circle me-1"></i>Current Plan</button>
                        @else
                        <form method="POST" action="{{ route('employer.subscription.subscribe', $plan) }}" onsubmit="return confirm('Subscribe to {{ $plan->name }} for {{ $plan->currency === 'INR' ? '₹' : $plan->currency }}{{ number_format($plan->price, 0) }}?')">
                            @csrf
                            <input type="text" name="coupon" class="form-control form-control-sm mb-2" placeholder="Coupon code (optional)">
                            <button class="btn btn-primary w-100">{{ $plan->price > 0 ? 'Subscribe' : 'Get Free Plan' }}</button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-4">No plans available right now.</div></div></div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h6 class="card-title">Why upgrade?</h6>
            <ul class="list-unstyled small">
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Post more job listings</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Search & view candidate profiles</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Larger team seats</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Interviews & assessments</li>
                <li><i class="bi bi-check-circle-fill text-success me-2"></i>Priority support</li>
            </ul>
            <hr>
            <a href="{{ route('employer.invoices.index') }}" class="btn btn-outline-secondary btn-sm w-100"><i class="bi bi-receipt me-1"></i>View Invoices</a>
        </div></div>
    </div>
</div>
@endsection
