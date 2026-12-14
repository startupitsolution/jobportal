<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Refund;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::with(['user', 'coupon'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('gateway'), fn ($q) => $q->where('gateway', $request->gateway))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qb) => $qb
                ->where('gateway_order_id', 'like', '%' . $request->q . '%')
                ->orWhere('gateway_payment_id', 'like', '%' . $request->q . '%')
                ->orWhereHas('user', fn ($u) => $u
                    ->where('name', 'like', '%' . $request->q . '%')
                    ->orWhere('email', 'like', '%' . $request->q . '%'))))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest()->paginate(15)->withQueryString();

        $counts = Payment::selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $revenue = Payment::where('status', 'paid')->sum('amount');

        return view('admin.payments.index', compact('payments', 'counts', 'revenue'));
    }

    public function show(Payment $payment)
    {
        $payment->load([
            'user',
            'coupon',
            'payable',
            'invoice.items',
            'refunds.requestedBy',
            'refunds.processedBy',
        ]);

        $webhooks = PaymentWebhook::where('gateway', $payment->gateway)
            ->latest()->take(10)->get();

        return view('admin.payments.show', compact('payment', 'webhooks'));
    }

    public function refunds(Request $request)
    {
        $refunds = Refund::with(['payment.user', 'requestedBy', 'processedBy'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(15)->withQueryString();

        $counts = Refund::selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return view('admin.refunds.index', compact('refunds', 'counts'));
    }

    public function processRefund(Request $request, Refund $refund)
    {
        abort_if(in_array($refund->status, ['processed', 'rejected']), 422, 'Refund already ' . $refund->status . '.');

        $request->validate([
            'status' => ['nullable', Rule::in(['approved', 'processed', 'rejected'])],
        ]);

        $status = $request->input('status', 'processed');
        $refund->update([
            'status' => $status,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        if (in_array($status, ['approved', 'processed'])) {
            $this->syncPaymentRefundStatus($refund->payment);
        }

        return back()->with('success', 'Refund marked as ' . $status . '.');
    }

    public function invoices(Request $request)
    {
        $invoices = Invoice::with(['user', 'payment'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qb) => $qb
                ->where('invoice_number', 'like', '%' . $request->q . '%')
                ->orWhereHas('user', fn ($u) => $u
                    ->where('name', 'like', '%' . $request->q . '%')
                    ->orWhere('email', 'like', '%' . $request->q . '%'))))
            ->latest()->paginate(15)->withQueryString();

        $counts = Invoice::selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return view('admin.invoices.index', compact('invoices', 'counts'));
    }

    public function invoice(Invoice $invoice)
    {
        $invoice->load(['items', 'user', 'payment']);
        return view('admin.invoices.show', compact('invoice'));
    }

    public function revenue()
    {
        $paid = fn () => Payment::where('status', 'paid')->whereNotNull('paid_at');

        $stats = [
            'total' => $paid()->sum('amount'),
            'this_month' => $paid()->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
            'today' => $paid()->whereDate('paid_at', today())->sum('amount'),
            'payments_count' => $paid()->count(),
            'pending_amount' => Payment::whereIn('status', ['created', 'pending'])->sum('amount'),
            'refunded_amount' => Payment::where('status', 'refunded')->sum('amount'),
        ];

        // Last 12 months revenue, grouped in PHP for DB-driver independence.
        $monthly = collect(range(11, 0))->mapWithKeys(fn ($i) => [now()->subMonths($i)->format('Y-m') => 0.0]);
        Payment::where('status', 'paid')
            ->where('paid_at', '>=', now()->subMonths(11)->startOfMonth())
            ->get(['paid_at', 'amount'])
            ->each(fn ($p) => $monthly[$p->paid_at->format('Y-m')] += (float) $p->amount);
        $monthly = $monthly->map(fn ($total, $month) => [
            'month' => $month,
            'label' => Carbon::parse($month . '-01')->format('M Y'),
            'total' => round($total, 2),
        ])->values();

        $byGateway = Payment::where('status', 'paid')
            ->selectRaw('gateway, COUNT(*) as payments_count, SUM(amount) as total')
            ->groupBy('gateway')->orderByDesc('total')->get();

        $byPlan = Subscription::whereNotNull('payment_id')
            ->join('payments', 'payments.id', '=', 'subscriptions.payment_id')
            ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')
            ->where('payments.status', 'paid')
            ->selectRaw('subscription_plans.name as plan_name, COUNT(*) as subscriptions_count, SUM(payments.amount) as total')
            ->groupBy('subscription_plans.id', 'subscription_plans.name')
            ->orderByDesc('total')->get();

        $byStatus = Payment::selectRaw('status, COUNT(*) as payments_count, SUM(amount) as total')
            ->groupBy('status')->orderByDesc('total')->get();

        return view('admin.revenue.index', compact('stats', 'monthly', 'byGateway', 'byPlan', 'byStatus'));
    }

    /**
     * Mark the underlying payment as refunded once approved/processed
     * refunds cover its full amount.
     */
    private function syncPaymentRefundStatus(?Payment $payment): void
    {
        if (!$payment || $payment->status === 'refunded') return;

        $refunded = Refund::where('payment_id', $payment->id)
            ->whereIn('status', ['approved', 'processed'])
            ->sum('amount');

        if ($refunded >= $payment->amount) {
            $payment->update(['status' => 'refunded']);
        }
    }
}
