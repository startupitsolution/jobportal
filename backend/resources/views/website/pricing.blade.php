@extends('layouts.website')
@section('title', 'Pricing — ' . ucfirst($target) . ' Plans')
@section('meta_description', 'Simple, transparent pricing for ' . $target . 's. Choose a plan that fits your career or hiring needs.')

@section('content')
@php
    $me = auth()->user();
    $currentPlanId = $me?->activeSubscription?->subscription_plan_id;
    $cur = fn($c) => $c === 'INR' ? '₹' : $c;
    $period = fn($p) => $p->price > 0
        ? '/' . $p->duration_value . ' ' . \Illuminate\Support\Str::plural($p->duration_unit, $p->duration_value)
        : '';
    $featureText = function ($f) {
        if ($f->value) return $f->label . ' — ' . $f->value;
        if ($f->limit_value !== null) return $f->label . ' (' . ($f->limit_value < 0 ? 'Unlimited' : $f->limit_value) . ')';
        return $f->label;
    };
@endphp

{{-- ═══════════ HERO ═══════════ --}}
<section class="page-hero">
    <div class="container text-center">
        <span class="hero-eyebrow">Pricing</span>
        <h1 class="page-hero-title">Simple, transparent pricing</h1>
        <p class="page-hero-subtitle mx-auto">Pick the plan that fits — upgrade, downgrade or cancel anytime from your dashboard.</p>

        <div class="pricing-toggle mt-4" role="tablist" aria-label="Choose audience">
            <a href="{{ route('pricing', ['audience' => 'candidate']) }}" class="toggle-btn {{ $target === 'candidate' ? 'active' : '' }}" @if($target==='candidate') aria-current="true" @endif>
                <i class="bi bi-person-badge me-1"></i>For Job Seekers
            </a>
            <a href="{{ route('pricing', ['audience' => 'employer']) }}" class="toggle-btn {{ $target === 'employer' ? 'active' : '' }}" @if($target==='employer') aria-current="true" @endif>
                <i class="bi bi-building me-1"></i>For Employers
            </a>
        </div>
    </div>
</section>

{{-- ═══════════ TRUST STRIP ═══════════ --}}
<section class="section pt-0">
    <div class="container">
        <div class="row g-3 justify-content-center text-center">
            <div class="col-6 col-md-4 col-lg-3">
                <div class="kpi-card h-100"><div class="kpi-icon kpi-blue"><i class="bi bi-shield-lock"></i></div><div><div class="fw-bold small">Secure payments</div><div class="text-muted xsmall">Powered by Razorpay</div></div></div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="kpi-card h-100"><div class="kpi-icon kpi-purple"><i class="bi bi-lightning-charge"></i></div><div><div class="fw-bold small">Instant activation</div><div class="text-muted xsmall">Access unlocks on payment</div></div></div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="kpi-card h-100"><div class="kpi-icon kpi-teal"><i class="bi bi-arrow-counterclockwise"></i></div><div><div class="fw-bold small">Cancel anytime</div><div class="text-muted xsmall">No lock-in contracts</div></div></div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="kpi-card h-100"><div class="kpi-icon kpi-green"><i class="bi bi-receipt"></i></div><div><div class="fw-bold small">Tax invoice</div><div class="text-muted xsmall">Available after payment</div></div></div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════ PLANS ═══════════ --}}
<section class="section pt-0">
    <div class="container">
        @if($plans->isEmpty())
        <div class="empty-state">
            <i class="bi bi-tags display-4 text-muted"></i>
            <h5 class="mt-3">No {{ $target }} plans available right now</h5>
            <p class="text-muted">Please check back soon or contact us for custom pricing.</p>
            <a href="{{ route('contact') }}" class="btn btn-primary">Contact sales</a>
        </div>
        @else
        <div class="row g-4 justify-content-center align-items-stretch">
            @foreach($plans as $plan)
            @php $isCurrent = $currentPlanId === $plan->id; @endphp
            <div class="col-md-6 col-lg-{{ $plans->count() >= 3 ? '4' : ($plans->count() === 2 ? '5' : '6') }} d-flex">
                <div class="pricing-card w-100 {{ $plan->is_featured ? 'featured' : '' }} {{ $isCurrent ? 'border-primary' : '' }} d-flex flex-column">
                    @if($plan->is_featured)
                        <span class="pricing-badge"><i class="bi bi-star-fill"></i> Most Popular</span>
                    @endif
                    @if($isCurrent)
                        <span class="badge bg-primary mb-2 align-self-start">Your current plan</span>
                    @endif

                    <h5 class="pricing-name">{{ $plan->name }}</h5>
                    @if($plan->description)
                        <p class="text-muted small mb-3">{{ $plan->description }}</p>
                    @endif

                    <div class="pricing-price">
                        @if($plan->price > 0)
                            <span class="currency">{{ $cur($plan->currency) }}</span>{{ number_format($plan->price, $plan->price == floor($plan->price) ? 0 : 2) }}
                            <span class="period">{{ $period($plan) }}</span>
                        @else
                            <span class="currency">{{ $cur($plan->currency) }}</span>0<span class="period"> / free</span>
                        @endif
                    </div>
                    @if($plan->trial_days)
                        <div class="text-success small fw-semibold mb-2"><i class="bi bi-gift"></i> {{ $plan->trial_days }}-day free trial</div>
                    @endif

                    @if($plan->features->isNotEmpty())
                    <ul class="pricing-features">
                        @foreach($plan->features as $f)
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <span>{{ $featureText($f) }}</span>
                        </li>
                        @endforeach
                    </ul>
                    @endif

                    <div class="mt-auto pt-3">
                        @auth
                            @if($isCurrent)
                                @if($me->user_type === 'employer')
                                    <a href="{{ route('employer.subscription.index') }}" class="btn btn-outline-primary w-100">Manage subscription</a>
                                @elseif($me->user_type === 'candidate')
                                    <a href="{{ route('candidate.subscription.index') }}" class="btn btn-outline-primary w-100">Manage subscription</a>
                                @else
                                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-primary w-100">Manage subscription</a>
                                @endif
                            @elseif($me->user_type === $plan->target)
                                <form method="POST" action="{{ $plan->target === 'employer' ? route('employer.subscription.subscribe', $plan) : route('candidate.subscription.subscribe', $plan) }}">
                                    @csrf
                                    <button type="submit" class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-outline-primary' }} w-100">
                                        <i class="bi bi-lightning-charge me-1"></i>{{ $plan->price > 0 ? 'Subscribe now' : 'Get started free' }}
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('pricing', ['audience' => $me->user_type === 'employer' ? 'employer' : 'candidate']) }}" class="btn btn-outline-secondary w-100">
                                    Plans for {{ $me->user_type === 'employer' ? 'employers' : 'candidates' }}
                                </a>
                                <div class="text-muted xsmall text-center mt-2">This plan is for {{ $plan->target }} accounts.</div>
                            @endif
                        @else
                            <a href="{{ route('register', ['role' => $plan->target]) }}" class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-outline-primary' }} w-100">
                                {{ $plan->price > 0 ? 'Get started' : 'Start free' }} <i class="bi bi-arrow-right"></i>
                            </a>
                            <div class="text-muted xsmall text-center mt-2">Already have an account? <a href="{{ route('login') }}">Log in</a></div>
                        @endauth
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <p class="text-center text-muted mt-4 small">
            <i class="bi bi-info-circle me-1"></i>Prices are per billing period. Taxes may apply at checkout. You can cancel anytime — your plan stays active until the end of the paid period.
        </p>
        @endif
    </div>
</section>

{{-- ═══════════ FAQ STRIP ═══════════ --}}
@php $pricingFaqs = \App\Models\Faq::where('is_active', true)->orderBy('sort_order')->take(4)->get(); @endphp
@if($pricingFaqs->isNotEmpty())
<section class="section section-alt">
    <div class="container" style="max-width:800px">
        <div class="section-header justify-content-center text-center">
            <div>
                <h2 class="section-title">Pricing questions</h2>
                <p class="section-subtitle">Quick answers before you subscribe</p>
            </div>
        </div>
        <div class="accordion" id="pricingFaqAccordion">
            @foreach($pricingFaqs as $i => $faq)
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button {{ $i !== 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#pf{{ $i }}" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}">
                        {{ $faq->question }}
                    </button>
                </h3>
                <div id="pf{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#pricingFaqAccordion">
                    <div class="accordion-body">{{ $faq->answer }}</div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('faqs') }}" class="btn btn-outline-primary btn-sm">View all FAQs <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</section>
@endif

{{-- ═══════════ BOTTOM CTA ═══════════ --}}
<section class="section">
    <div class="container">
        <div class="gradient-card text-center">
            <h3>Still not sure which plan is right?</h3>
            <p class="mb-4" style="opacity:.9">Talk to our team — we'll help you pick the plan that matches your goals.</p>
            <a href="{{ route('contact') }}" class="btn btn-light btn-lg"><i class="bi bi-chat-dots me-1"></i>Contact us</a>
        </div>
    </div>
</section>
@endsection
