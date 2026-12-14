@extends('layouts.dashboard')
@section('title', 'Subscription')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Subscription')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Subscription</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@php
    $subStatus = [
        'active' => ['bi-check-circle', 'Active'],
        'trialing' => ['bi-hourglass-split', 'Trial'],
        'pending' => ['bi-clock', 'Pending'],
        'cancelled' => ['bi-slash-circle', 'Cancelled'],
        'expired' => ['bi-clock-history', 'Expired'],
        'failed' => ['bi-x-circle', 'Failed'],
    ];
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Subscription</h4>
        <p class="text-muted mb-0">Manage your plan and unlock premium features.</p>
    </div>
    <a href="{{ route('candidate.payments.index') }}" class="btn btn-outline-primary"><i class="bi bi-receipt me-1"></i>Payment History</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Current subscription --}}
        @if($active)
        @php $meta = $subStatus[$active->status] ?? ['bi-circle', ucfirst($active->status)]; @endphp
        <div class="card mb-4 border-primary">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="gradient-icon"><i class="bi bi-gem"></i></div>
                        <div>
                            <h5 class="mb-0">{{ $active->plan?->name ?? 'Current Plan' }}</h5>
                            <div class="text-muted small">
                                @if($active->trial_ends_at && $active->status === 'trialing')
                                    Trial ends {{ $active->trial_ends_at->format('d M Y') }}
                                @elseif($active->ends_at)
                                    {{ $active->ends_at->isFuture() ? 'Renews' : 'Ended' }} {{ $active->ends_at->format('d M Y') }}
                                @endif
                            </div>
                        </div>
                    </div>
                    <span class="status-badge status-{{ $active->status }}"><i class="bi {{ $meta[0] }}"></i>{{ $meta[1] }}</span>
                </div>
                <div class="row text-muted small g-3 mb-3">
                    <div class="col-auto"><span class="info-label d-block">Started</span>{{ $active->starts_at?->format('d M Y') ?? '-' }}</div>
                    <div class="col-auto"><span class="info-label d-block">Amount paid</span>Rs. {{ number_format($active->amount_paid ?? 0, 2) }}</div>
                    @if($active->cancelled_at)<div class="col-auto"><span class="info-label d-block">Cancelled</span>{{ $active->cancelled_at->format('d M Y') }}</div>@endif
                </div>
                @if(in_array($active->status, ['active', 'trialing']) && !$active->cancelled_at)
                <form method="POST" action="{{ route('candidate.subscription.cancel', $active) }}" onsubmit="return confirm('Cancel your subscription? You will keep access until the end of the billing period.')">
                    @csrf
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-slash-circle me-1"></i>Cancel Subscription</button>
                </form>
                @endif
            </div>
        </div>
        @else
        <div class="card mb-4"><div class="card-body text-center py-4">
            <div class="gradient-icon mx-auto mb-3" style="opacity:.5"><i class="bi bi-gem"></i></div>
            <h5>You're on the Free plan</h5>
            <p class="text-muted mb-0">Upgrade below for premium templates, priority review and more.</p>
        </div></div>
        @endif

        {{-- Plans --}}
        <h5 class="mb-3">Available Plans</h5>
        @if($plans->isEmpty())
        <div class="card"><div class="card-body text-center py-4"><p class="text-muted mb-0">No plans available right now.</p></div></div>
        @else
        <div class="row g-3">
            @foreach($plans as $plan)
            @php $isCurrent = $active && $active->subscription_plan_id === $plan->id; @endphp
            <div class="col-md-6">
                <div class="card pricing-card h-100 {{ $plan->is_featured ? 'featured' : '' }} {{ $isCurrent ? 'border-primary' : '' }}" style="padding:1.5rem">
                    @if($plan->is_featured)<span class="pricing-badge">Most Popular</span>@endif
                    <div class="pricing-name">{{ $plan->name }}</div>
                    @if($plan->description)<p class="text-muted small mb-2">{{ $plan->description }}</p>@endif
                    <div class="pricing-price" style="font-size:1.9rem">
                        {{ $plan->currency === 'INR' ? 'Rs.' : $plan->currency . ' ' }}{{ number_format($plan->price, 0) }}
                        <small class="fs-6 text-muted fw-normal">/ {{ $plan->duration_value }} {{ $plan->duration_unit }}{{ $plan->trial_days ? ' · ' . $plan->trial_days . '-day trial' : '' }}</small>
                    </div>
                    @if($plan->features->count())
                    <ul class="pricing-features small">
                        @foreach($plan->features->take(6) as $f)
                        <li><i class="bi bi-check-circle-fill"></i>{{ $f->label }}</li>
                        @endforeach
                        @if($plan->features->count() > 6)<li class="text-muted">+{{ $plan->features->count() - 6 }} more</li>@endif
                    </ul>
                    @endif
                    @if($isCurrent)
                    <button class="btn btn-secondary w-100" disabled><i class="bi bi-check-lg me-1"></i>Current Plan</button>
                    @else
                    <form method="POST" action="{{ route('candidate.subscription.subscribe', $plan) }}">
                        @csrf
                        <input name="coupon" class="form-control form-control-sm mb-2" placeholder="Coupon code (optional)">
                        <button class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-outline-primary' }} w-100">
                            <i class="bi bi-credit-card me-1"></i>{{ $plan->price > 0 ? 'Subscribe' : 'Get Started' }}
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @endif

        {{-- Subscription history --}}
        @if($history->isNotEmpty())
        <h5 class="mt-4 mb-3">Subscription History</h5>
        <div class="card"><div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Plan</th><th>Status</th><th>Started</th><th>Ends</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @foreach($history as $sub)
                        <tr>
                            <td class="fw-semibold">{{ $sub->plan?->name ?? '-' }}</td>
                            <td>@php $m = $subStatus[$sub->status] ?? ['bi-circle', ucfirst($sub->status)]; @endphp<span class="status-badge status-{{ $sub->status }}"><i class="bi {{ $m[0] }}"></i>{{ $m[1] }}</span></td>
                            <td>{{ $sub->starts_at?->format('d M Y') ?? '-' }}</td>
                            <td>{{ $sub->ends_at?->format('d M Y') ?? '-' }}</td>
                            <td class="text-end">Rs. {{ number_format($sub->amount_paid ?? 0, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div></div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h6 class="card-title mb-3"><i class="bi bi-shield-check me-2 text-primary"></i>Why upgrade?</h6>
            <ul class="list-unstyled small mb-0">
                <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Premium resume templates & unlimited downloads</li>
                <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Priority application review</li>
                <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Featured profile in employer searches</li>
                <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Advanced job alerts & filters</li>
                <li class="d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Direct messaging with employers</li>
            </ul>
        </div></div>
        <div class="card mt-4"><div class="card-body">
            <h6 class="card-title mb-2"><i class="bi bi-question-circle me-2 text-primary"></i>Questions?</h6>
            <p class="text-muted small mb-2">Need a custom plan or have billing questions?</p>
            <a href="{{ route('contact') }}" class="small fw-semibold">Contact support <i class="bi bi-arrow-right"></i></a>
        </div></div>
    </div>
</div>
@endsection
