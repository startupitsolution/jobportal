<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $service,
        private PaymentService $payments,
    ) {}

    public function index()
    {
        $user = auth()->user();
        $active = $this->service->activeSubscription($user)?->load('plan.features');
        $plans = SubscriptionPlan::where('is_active', true)->where('target', 'employer')
            ->with('features')->orderBy('price')->get();
        $usage = $active
            ? $active->usages()->pluck('used', 'feature_key')
            : collect();

        return view('employer.subscription.index', compact('active', 'plans', 'usage'));
    }

    public function subscribe(Request $request, SubscriptionPlan $plan)
    {
        abort_unless($plan->is_active && $plan->target === 'employer', 404);
        $order = $this->payments->createOrder($request->user(), $plan, $request->input('coupon'));
        return view('website.checkout', compact('order', 'plan'));
    }

    public function cancel(Subscription $subscription)
    {
        abort_unless($subscription->user_id === auth()->id(), 403);
        $this->service->cancel($subscription);
        return back()->with('success', 'Subscription cancelled. It remains active until expiry.');
    }

    public function invoices()
    {
        $invoices = Invoice::where('user_id', auth()->id())->latest()->paginate(10);
        return view('employer.subscription.invoices', compact('invoices'));
    }

    public function invoice(Invoice $invoice)
    {
        abort_unless($invoice->user_id === auth()->id() || auth()->user()->isAdmin(), 403);
        $invoice->load('items', 'payment');
        return view('employer.subscription.invoice', compact('invoice'));
    }
}
