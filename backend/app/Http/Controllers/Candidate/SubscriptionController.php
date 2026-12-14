<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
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
        $active = $this->service->activeSubscription($user);
        $plans = SubscriptionPlan::where('is_active', true)->where('target', 'candidate')
            ->with('features')->orderBy('price')->get();
        $history = $user->subscriptions()->with('plan')->latest()->get();

        return view('candidate.subscription', compact('active', 'plans', 'history'));
    }

    public function subscribe(Request $request, SubscriptionPlan $plan)
    {
        abort_unless($plan->is_active && $plan->target === 'candidate', 404);

        $order = $this->payments->createOrder(
            $request->user(),
            $plan,
            $request->input('coupon')
        );

        return view('website.checkout', compact('order', 'plan'));
    }

    public function cancel(Subscription $subscription)
    {
        abort_unless($subscription->user_id === auth()->id(), 403);
        $this->service->cancel($subscription);
        return back()->with('success', 'Subscription cancelled.');
    }

    public function payments()
    {
        $payments = auth()->user()->payments()->with('plan')->latest()->paginate(10);
        return view('candidate.payments', compact('payments'));
    }
}
