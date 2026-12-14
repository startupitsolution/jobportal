@extends('layouts.website')
@section('title', 'Checkout — ' . $plan->name)
@section('meta_description', 'Complete your ' . $plan->name . ' subscription purchase.')

@section('content')
@php
    $cur = $order['currency'] ?? ($plan->currency ?? 'INR');
    $sym = fn($c) => $c === 'INR' ? '₹' : $c;
    $fmt = fn($a) => $sym($cur) . number_format((float) $a, ((float) $a) == floor((float) $a) ? 0 : 2);
    $isTest = ($order['mode'] ?? 'live') === 'test';
    $billingRoute = $plan->target === 'employer' ? 'employer.subscription.index' : 'candidate.subscription.index';
    $subscribeRoute = $plan->target === 'employer' ? route('employer.subscription.subscribe', $plan) : route('candidate.subscription.subscribe', $plan);
    $adjustment = (float) $order['amount'] - (float) $plan->price;
@endphp

<section class="section">
    <div class="container" style="max-width:960px">
        <div class="row g-4 justify-content-center">

            {{-- ═══ ORDER SUMMARY ═══ --}}
            <div class="col-lg-6 order-lg-2">
                <div class="card h-100">
                    <div class="card-body p-4">
                        <h5 class="mb-1">Order summary</h5>
                        <p class="text-muted small mb-4">Review your plan before paying.</p>

                        <div class="d-flex justify-content-between align-items-start mb-3 pb-3 border-bottom">
                            <div>
                                <div class="fw-bold">{{ $plan->name }}</div>
                                <div class="text-muted small">
                                    {{ $plan->duration_value }} {{ \Illuminate\Support\Str::plural($plan->duration_unit, $plan->duration_value) }} subscription
                                    @if($plan->trial_days) · {{ $plan->trial_days }}-day trial @endif
                                </div>
                            </div>
                            <div class="text-end fw-bold">{{ $fmt($plan->price) }}</div>
                        </div>

                        @if(abs($adjustment) > 0.004)
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">{{ $adjustment < 0 ? 'Coupon discount' : 'Taxes & fees' }}</span>
                            <span class="{{ $adjustment < 0 ? 'text-success' : '' }}">{{ $adjustment < 0 ? '−' : '+' }}{{ $fmt(abs($adjustment)) }}</span>
                        </div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <span class="fw-bold">Total payable</span>
                            <span class="fs-4 fw-bold text-primary">{{ $fmt($order['amount']) }}</span>
                        </div>
                        <div class="text-muted xsmall mt-1">Order ref: #{{ $order['payment_id'] }} · {{ $cur }}</div>

                        {{-- Coupon --}}
                        <form method="POST" action="{{ $subscribeRoute }}" class="mt-4 pt-3 border-top">
                            @csrf
                            <label for="coupon" class="form-label small fw-semibold mb-1">Have a coupon code?</label>
                            <div class="input-group">
                                <input type="text" name="coupon" id="coupon" class="form-control" placeholder="e.g. WELCOME10" value="{{ old('coupon') }}" maxlength="30">
                                <button class="btn btn-outline-primary" type="submit">Apply</button>
                            </div>
                            <div class="form-text">Applying a coupon recalculates your order.</div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ═══ PAYMENT ═══ --}}
            <div class="col-lg-6 order-lg-1">
                <div class="card h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h5 class="mb-0">Payment</h5>
                            @if($isTest)
                                <span class="badge bg-warning-subtle text-warning-emphasis border"><i class="bi bi-tools me-1"></i>Test mode</span>
                            @else
                                <span class="badge bg-success-subtle text-success border"><i class="bi bi-shield-check me-1"></i>Live</span>
                            @endif
                        </div>
                        <p class="text-muted small mb-4">
                            @if($isTest)
                                Test mode is enabled — no real money will be charged.
                            @else
                                You'll complete the payment on Razorpay's secure checkout (cards, UPI, netbanking & wallets).
                            @endif
                        </p>

                        {{-- Payment method display --}}
                        <div class="d-flex align-items-center gap-3 p-3 mb-4 rounded" style="background:var(--gradient-soft, #F5F6FC); border:1px solid var(--border, #E4E6F2);">
                            <div class="kpi-icon kpi-blue" style="width:44px;height:44px;font-size:1.2rem"><i class="bi bi-credit-card-2-front"></i></div>
                            <div>
                                <div class="fw-semibold small">Razorpay</div>
                                <div class="text-muted xsmall">Secure checkout · {{ $cur }} {{ $fmt($order['amount']) }}</div>
                            </div>
                            <i class="bi bi-lock-fill text-muted ms-auto"></i>
                        </div>

                        <div id="payStatus"></div>

                        @if($isTest)
                        <button type="button" id="payBtn" class="btn btn-success w-100 btn-lg">
                            <i class="bi bi-play-circle me-1"></i>Simulate successful payment
                        </button>
                        <div class="text-center mt-2 text-muted small">
                            <i class="bi bi-info-circle"></i> Test transactions are marked paid instantly without charging.
                        </div>
                        @else
                        <button type="button" id="payBtn" class="btn btn-primary w-100 btn-lg">
                            <i class="bi bi-lock me-1"></i>Pay {{ $fmt($order['amount']) }} securely
                        </button>
                        <div class="text-center mt-2 text-muted small">
                            <i class="bi bi-shield-lock"></i> Secured by Razorpay · 256-bit encryption
                        </div>
                        @endif

                        <div class="text-muted xsmall text-center mt-3">
                            A tax invoice is generated and available in your billing area after successful payment.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const btn = document.getElementById('payBtn');
    const status = document.getElementById('payStatus');
    const VERIFY_URL = @json(route('payments.verify'));
    const CSRF = @json(csrf_token());
    const MODE = @json($order['mode'] ?? 'live');
    const ORDER = @json([
        'payment_id' => $order['payment_id'],
        'order_id' => $order['order_id'] ?? null,
        'key' => $order['key'] ?? null,
        'amount_paise' => (int) round(((float) $order['amount']) * 100),
        'currency' => $order['currency'] ?? 'INR',
        'prefill' => $order['prefill'] ?? [],
    ]);
    const PLAN_NAME = @json($plan->name);
    const SUCCESS_URL = @json(route($billingRoute));

    function showAlert(kind, html) {
        status.innerHTML = '<div class="alert alert-' + kind + ' py-2 small">' + html + '</div>';
        status.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function verifyPayment(payload) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Verifying payment…';
        return fetch(VERIFY_URL, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
            },
            body: JSON.stringify(payload),
        }).then(r => r.json().then(j => ({ ok: r.ok, body: j })));
    }

    function onVerified() {
        status.innerHTML = '<div class="alert alert-success"><i class="bi bi-check-circle-fill me-1"></i> Payment verified — your subscription is now active. Redirecting…</div>';
        setTimeout(() => { window.location.href = SUCCESS_URL; }, 1200);
    }

    function onFailed(msg) {
        btn.disabled = false;
        btn.innerHTML = MODE === 'test'
            ? '<i class="bi bi-play-circle me-1"></i>Simulate successful payment'
            : '<i class="bi bi-lock me-1"></i>Pay securely';
        showAlert('danger', '<i class="bi bi-x-circle me-1"></i>' + msg);
    }

    // Test mode — verifyAndActivate auto-marks paid server-side.
    if (MODE === 'test') {
        btn.addEventListener('click', function () {
            verifyPayment({ payment_id: ORDER.payment_id }).then(res => {
                if (res.ok && res.body && res.body.success) { onVerified(); return; }
                onFailed((res.body && res.body.message) || 'Payment could not be verified. Please try again or contact support.');
            }).catch(() => onFailed('Network error while verifying payment. Please try again.'));
        });
        return;
    }

    // Live mode — Razorpay checkout.js
    btn.addEventListener('click', function () {
        if (typeof Razorpay === 'undefined') {
            showAlert('warning', 'Payment gateway failed to load. Please refresh and try again.');
            return;
        }
        const options = {
            key: ORDER.key,
            amount: ORDER.amount_paise,
            currency: ORDER.currency,
            name: @json(config('app.name')),
            description: PLAN_NAME + ' subscription',
            order_id: ORDER.order_id,
            prefill: ORDER.prefill,
            theme: { color: '#2447F5' },
            modal: { ondismiss: function () {
                showAlert('secondary', '<i class="bi bi-x-circle me-1"></i>Payment cancelled — no amount was charged. You can try again anytime.');
            }},
            handler: function (response) {
                verifyPayment({
                    payment_id: ORDER.payment_id,
                    razorpay_order_id: response.razorpay_order_id,
                    razorpay_payment_id: response.razorpay_payment_id,
                    razorpay_signature: response.razorpay_signature,
                }).then(res => {
                    if (res.ok && res.body && res.body.success) { onVerified(); return; }
                    // Payment may still confirm via gateway webhook — be honest, not fake.
                    status.innerHTML = '<div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>' +
                        'Payment submitted to Razorpay. If the amount was captured, your subscription activates automatically once the gateway confirms it — ' +
                        'you\'ll see a notification and invoice shortly. <a href="' + SUCCESS_URL + '">Check billing status</a>.</div>';
                    btn.disabled = false;
                }).catch(() => {
                    status.innerHTML = '<div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>' +
                        'We could not reach the verification service. If your payment was captured it will activate automatically — check your notifications or billing page shortly.</div>';
                    btn.disabled = false;
                });
            }
        };
        new Razorpay(options).open();
    });
})();
</script>
@if($isTest === false)
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endif
@endpush
