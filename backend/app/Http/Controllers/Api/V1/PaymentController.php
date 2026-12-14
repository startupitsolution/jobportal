<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\SubscriptionPlan;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends BaseApiController
{
    public function __construct(private PaymentService $payments) {}

    public function subscriptions(Request $request)
    {
        $subs = $request->user()->subscriptions()->with('plan')->latest()->get();
        return $this->ok(['subscriptions' => $subs]);
    }

    public function createOrder(Request $request)
    {
        $data = $request->validate([
            'plan_slug' => 'required|exists:subscription_plans,slug',
            'coupon' => 'nullable|string|max:30',
        ]);

        $plan = SubscriptionPlan::where('slug', $data['plan_slug'])->where('is_active', true)->firstOrFail();
        abort_unless($plan->target === $request->user()->user_type, 403, 'This plan is not for your account type.');

        try {
            $order = $this->payments->createOrder($request->user(), $plan, $data['coupon'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->ok(['order' => $order]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'razorpay_order_id' => 'nullable|string',
            'razorpay_payment_id' => 'nullable|string',
            'razorpay_signature' => 'nullable|string',
        ]);

        try {
            $payment = $this->payments->verifyAndActivate($request->user(), $data);
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->ok([
            'payment' => $payment->only('id', 'amount', 'currency', 'status'),
            'subscription' => $payment->subscription?->load('plan'),
        ], 'Payment successful. Subscription activated.');
    }

    public function webhook(Request $request, string $gateway)
    {
        $result = $this->payments->handleWebhook($request, $gateway);
        return response()->json($result);
    }

    public function history(Request $request)
    {
        $payments = $request->user()->payments()->with('payable')->latest()->paginate(15);
        return $this->paginated($payments);
    }

    public function invoices(Request $request)
    {
        $invoices = Invoice::where('user_id', $request->user()->id)->with('items')->latest()->paginate(15);
        return $this->paginated($invoices);
    }

    public function invoiceShow(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);
        return $this->ok(['invoice' => $invoice->load('items', 'payment:id,amount,currency,status,paid_at,gateway')]);
    }

    public function requestRefund(Request $request, \App\Models\Payment $payment)
    {
        abort_unless($payment->user_id === $request->user()->id, 403);
        $data = $request->validate(['reason' => 'required|string|min:10|max:1000']);
        abort_unless($payment->status === 'paid', 422, 'Only successful payments can be refunded.');
        abort_if($payment->refunds()->whereIn('status', ['pending', 'approved'])->exists(), 422, 'A refund request already exists.');

        $refund = $payment->refunds()->create([
            'requested_by' => $request->user()->id,
            'amount' => $payment->amount,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return $this->ok(['refund' => $refund], 'Refund request submitted.', 201);
    }

    public function validateCoupon(Request $request)
    {
        $request->validate(['code' => 'required|string', 'plan_slug' => 'required|exists:subscription_plans,slug']);

        $plan = SubscriptionPlan::where('slug', $request->plan_slug)->firstOrFail();
        $coupon = Coupon::where('code', strtoupper($request->code))
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();

        if (!$coupon->isValidFor($request->user(), (float) $plan->price)) {
            return $this->fail('Coupon is not valid for this plan.', 422);
        }

        $discount = $coupon->discountFor((float) $plan->price);

        return $this->ok([
            'valid' => true,
            'discount' => round($discount, 2),
            'final_price' => max(0, $plan->price - $discount),
        ]);
    }

    public function cancelSubscription(Request $request, \App\Models\Subscription $subscription)
    {
        abort_unless($subscription->user_id === $request->user()->id, 403);
        app(\App\Services\SubscriptionService::class)->cancel($subscription);
        return $this->ok(null, 'Subscription cancelled.');
    }
}
