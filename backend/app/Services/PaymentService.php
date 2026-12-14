<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Payment orchestration. Currently wired for Razorpay.
 * Falls back to a "test mode" path when payment_test_mode setting is on
 * or keys are absent — useful for local development.
 */
class PaymentService
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private NotificationService $notifications,
    ) {}

    /**
     * Create a checkout order for a plan. Returns data the client needs
     * (Razorpay order id, key, amount) or a simulated order in test mode.
     */
    public function createOrder(User $user, SubscriptionPlan $plan, ?string $couponCode = null): array
    {
        [$amount, $coupon] = $this->priceAfterCoupon($plan, $couponCode, $user);
        $tax = round($amount * ((float) \App\Models\Setting::get('tax_percentage', 0) / 100), 2);
        $total = $amount + $tax;

        $payment = Payment::create([
            'user_id' => $user->id,
            'payable_type' => SubscriptionPlan::class,
            'payable_id' => $plan->id,
            'gateway' => 'razorpay',
            'amount' => $total,
            'currency' => \App\Models\Setting::get('default_currency', 'INR'),
            'tax_amount' => $tax,
            'discount_amount' => max(0, (float) $plan->price - $amount),
            'coupon_id' => $coupon?->id,
            'status' => 'created',
            'meta' => [
                'description' => 'Subscription: ' . $plan->name,
                'plan_slug' => $plan->slug,
                'coupon' => $couponCode,
                'subtotal' => $amount,
                'tax' => $tax,
            ],
        ]);

        if ($this->testMode()) {
            $meta = $payment->meta ?? [];
            $meta['transaction_id'] = 'test_' . Str::random(20);
            $payment->update(['meta' => $meta]);
            return [
                'mode' => 'test',
                'payment_id' => $payment->id,
                'order_id' => 'order_test_' . $payment->id,
                'amount' => $total,
                'currency' => $payment->currency,
            ];
        }

        $order = $this->razorpay()->createOrder([
            'amount' => (int) round($total * 100),
            'currency' => $payment->currency,
            'receipt' => 'pay_' . $payment->id,
            'notes' => ['payment_id' => $payment->id, 'user_id' => $user->id],
        ]);

        $payment->update(['gateway_order_id' => $order['id']]);

        return [
            'mode' => 'live',
            'payment_id' => $payment->id,
            'order_id' => $order['id'],
            'key' => config('services.razorpay.key'),
            'amount' => $total,
            'currency' => $payment->currency,
            'prefill' => ['name' => $user->name, 'email' => $user->email, 'contact' => $user->phone],
        ];
    }

    /**
     * Verify a client-completed payment (Razorpay signature verify
     * or test-mode auto-success), then activate the subscription.
     */
    public function verifyAndActivate(User $user, array $payload): Payment
    {
        $payment = Payment::findOrFail($payload['payment_id']);
        abort_unless($payment->user_id === $user->id, 403);

        if ($this->testMode()) {
            $payment->update(['status' => 'paid', 'paid_at' => now()]);
        } else {
            $verified = $this->razorpay()->verifySignature(
                $payload['razorpay_order_id'],
                $payload['razorpay_payment_id'],
                $payload['razorpay_signature'],
            );
            if (!$verified) {
                $meta = $payment->meta ?? [];
                $meta['failure_reason'] = 'signature_mismatch';
                $payment->update(['status' => 'failed', 'meta' => $meta]);
                throw new RuntimeException('Payment verification failed.');
            }
            $payment->update([
                'status' => 'paid',
                'gateway_payment_id' => $payload['razorpay_payment_id'],
                'paid_at' => now(),
            ]);
        }

        DB::transaction(function () use ($payment, $user) {
            $plan = $payment->plan;
            abort_unless($plan, 422, 'Payment is not linked to a plan.');
            $subscription = $this->subscriptions->activate($user, $plan);
            $subscription->update([
                'payment_id' => $payment->id,
                'amount_paid' => $payment->amount,
            ]);
            $this->createInvoice($payment, $subscription->id);
        });

        $this->notifications->send($user, 'payment_success', [
            'amount' => $payment->formatted_amount,
            'invoice_number' => $payment->invoice?->invoice_number ?? 'N/A',
        ]);

        return $payment->fresh();
    }

    /**
     * Razorpay webhook — signature-checked, idempotent.
     */
    public function handleWebhook(\Illuminate\Http\Request $request, string $gateway): array
    {
        abort_unless($gateway === 'razorpay', 404);

        $signature = $request->header('X-Razorpay-Signature', '');
        $body = $request->getContent();
        $secret = config('services.razorpay.webhook_secret');

        $valid = $secret
            ? hash_equals(hash_hmac('sha256', $body, $secret), $signature)
            : $this->testMode();

        $event = $request->input('event', 'unknown');

        $webhook = PaymentWebhook::create([
            'gateway' => $gateway,
            'event_type' => $event,
            'payload' => $request->all(),
            'signature_valid' => $valid,
            'processed' => false,
        ]);

        if (!$valid) {
            $webhook->update(['processed' => true, 'processed_at' => now()]);
            return ['status' => 'invalid_signature'];
        }

        try {
            $entity = $request->input('payload.payment.entity', []);
            $orderId = $entity['order_id'] ?? null;
            $payment = $orderId ? Payment::where('gateway_order_id', $orderId)->first() : null;

            if ($payment && $event === 'payment.captured' && $payment->status !== 'paid') {
                DB::transaction(function () use ($payment, $entity) {
                    $payment->update([
                        'status' => 'paid',
                        'gateway_payment_id' => $entity['id'] ?? null,
                        'paid_at' => now(),
                    ]);
                    $plan = $payment->plan;
                    if ($plan) {
                        $subscription = $this->subscriptions->activate($payment->user, $plan);
                        $subscription->update([
                            'payment_id' => $payment->id,
                            'amount_paid' => $payment->amount,
                        ]);
                        $this->createInvoice($payment, $subscription->id);
                    }
                });
            }

            $webhook->update(['processed' => true, 'processed_at' => now()]);
            return ['status' => 'ok'];
        } catch (\Throwable $e) {
            Log::error('Webhook processing failed', ['error' => $e->getMessage()]);
            $webhook->update(['processed' => true, 'processed_at' => now()]);
            return ['status' => 'error'];
        }
    }

    public function refund(Payment $payment, float $amount, User $requestedBy, ?string $reason = null): \App\Models\Refund
    {
        return \App\Models\Refund::create([
            'payment_id' => $payment->id,
            'requested_by' => $requestedBy->id,
            'amount' => $amount,
            'reason' => $reason,
            'status' => 'pending',
        ]);
    }

    private function createInvoice(Payment $payment, ?int $subscriptionId = null): Invoice
    {
        $meta = $payment->meta ?? [];
        $invoice = Invoice::create([
            'user_id' => $payment->user_id,
            'payment_id' => $payment->id,
            'subscription_id' => $subscriptionId,
            'invoice_number' => 'INV-' . now()->format('Y') . '-' . str_pad($payment->id, 6, '0', STR_PAD_LEFT),
            'subtotal' => $meta['subtotal'] ?? $payment->amount,
            'tax' => $meta['tax'] ?? 0,
            'discount' => $payment->discount_amount ?? 0,
            'total' => $payment->amount,
            'currency' => $payment->currency,
            'status' => 'paid',
            'issued_at' => now(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => $meta['description'] ?? 'Subscription',
            'quantity' => 1,
            'unit_price' => $meta['subtotal'] ?? $payment->amount,
            'total' => $meta['subtotal'] ?? $payment->amount,
        ]);

        return $invoice;
    }

    /**
     * Returns [discounted_amount, Coupon|null].
     */
    private function priceAfterCoupon(SubscriptionPlan $plan, ?string $couponCode, User $user): array
    {
        $price = (float) $plan->price;
        if (!$couponCode) return [$price, null];

        $coupon = \App\Models\Coupon::where('code', strtoupper($couponCode))
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();

        if (!$coupon || !$coupon->isValidFor($user, $price)) {
            throw new InvalidArgumentException('Invalid or expired coupon code.');
        }

        return [max(0, $price - $coupon->discountFor($price)), $coupon];
    }

    private function testMode(): bool
    {
        return (bool) \App\Models\Setting::get('payment_test_mode', true)
            || empty(config('services.razorpay.key'));
    }

    private function razorpay(): RazorpayAdapter
    {
        return new RazorpayAdapter(
            config('services.razorpay.key'),
            config('services.razorpay.secret'),
        );
    }
}
