<?php

namespace App\Services\Reports;

use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Builder;

class RevenueReportService extends BaseReportService
{
    public function key(): string
    {
        return 'revenue';
    }

    private const STATUSES = ['created', 'pending', 'paid', 'failed', 'refunded', 'cancelled'];

    public function summary(ReportRange $r): array
    {
        $paid = Payment::where('status', 'paid')->whereBetween('paid_at', [$r->from, $r->to]);
        $gross = (clone $paid)->sum('amount');
        $refunded = Refund::whereIn('status', ['approved', 'processed'])->whereBetween('processed_at', [$r->from, $r->to])->sum('amount');
        $inRange = Payment::whereBetween('created_at', [$r->from, $r->to]);
        $byStatus = (clone $inRange)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return [
            ['label' => 'Gross Revenue', 'value' => '$' . number_format($gross, 2), 'icon' => 'bi-cash-stack', 'color' => 'kpi-purple'],
            ['label' => 'Net Revenue', 'value' => '$' . number_format(max(0, $gross - $refunded), 2), 'icon' => 'bi-graph-up', 'color' => 'kpi-green'],
            ['label' => 'Successful Transactions', 'value' => (clone $paid)->count(), 'icon' => 'bi-check2-circle', 'color' => 'kpi-green'],
            ['label' => 'Pending', 'value' => (int) ($byStatus['pending'] ?? 0) + (int) ($byStatus['created'] ?? 0), 'icon' => 'bi-hourglass', 'color' => 'kpi-amber'],
            ['label' => 'Failed', 'value' => (int) ($byStatus['failed'] ?? 0), 'icon' => 'bi-x-circle', 'color' => 'kpi-red'],
            ['label' => 'Refunds', 'value' => '$' . number_format($refunded, 2), 'icon' => 'bi-arrow-counterclockwise', 'color' => 'kpi-red'],
            ['label' => 'Refund Count', 'value' => Refund::whereBetween('created_at', [$r->from, $r->to])->count(), 'icon' => 'bi-arrow-return-left', 'color' => 'kpi-teal'],
            ['label' => 'Avg. Transaction', 'value' => $paid->count() ? '$' . number_format($gross / $paid->count(), 2) : '$0.00', 'icon' => 'bi-calculator', 'color' => 'kpi-blue'],
        ];
    }

    public function charts(ReportRange $r): array
    {
        $expr = $r->bucketExpression('paid_at');
        $labels = $r->bucketLabels();
        $index = array_flip($labels);
        $zero = fn () => array_fill(0, count($labels), 0);

        $gross = $zero();
        foreach (Payment::where('status', 'paid')->whereBetween('paid_at', [$r->from, $r->to])
            ->selectRaw("{$expr} as bucket, SUM(amount) as total")->groupBy('bucket')->get() as $row) {
            if (isset($index[$row->bucket])) $gross[$index[$row->bucket]] = (float) $row->total;
        }

        $refunds = $zero();
        $refExpr = $r->bucketExpression('processed_at');
        foreach (Refund::whereIn('status', ['approved', 'processed'])->whereBetween('processed_at', [$r->from, $r->to])
            ->selectRaw("{$refExpr} as bucket, SUM(amount) as total")->groupBy('bucket')->get() as $row) {
            if (isset($index[$row->bucket])) $refunds[$index[$row->bucket]] = (float) $row->total;
        }

        $net = array_map(fn ($g, $f) => round($g - $f, 2), $gross, $refunds);

        $byPlan = Payment::where('payments.status', 'paid')->whereBetween('payments.paid_at', [$r->from, $r->to])
            ->join('subscription_plans', 'subscription_plans.id', '=', 'payments.payable_id')
            ->where('payments.payable_type', \App\Models\SubscriptionPlan::class)
            ->selectRaw('subscription_plans.name, SUM(payments.amount) as total')
            ->groupBy('subscription_plans.id', 'subscription_plans.name')
            ->orderByDesc('total')->limit(8)->pluck('total', 'name');

        $byMethod = Payment::where('payments.status', 'paid')->whereBetween('payments.paid_at', [$r->from, $r->to])
            ->selectRaw('gateway, COUNT(*) as cnt, SUM(amount) as total')
            ->groupBy('gateway')->pluck('total', 'gateway');

        return [
            [
                'title' => 'Revenue Over Time',
                'type' => 'bar',
                'labels' => array_map(fn ($k) => $r->bucketLabel($k), $labels),
                'datasets' => [
                    ['label' => 'Gross', 'data' => $gross, 'color' => '#7138E8', 'type' => 'bar'],
                    ['label' => 'Refunds', 'data' => $refunds, 'color' => '#EF4444', 'type' => 'bar'],
                    ['label' => 'Net', 'data' => $net, 'color' => '#22C55E', 'type' => 'line'],
                ],
            ],
            [
                'title' => 'Revenue by Plan',
                'type' => 'doughnut',
                'labels' => $byPlan->keys()->all(),
                'datasets' => [['label' => 'Revenue', 'data' => $byPlan->values()->map(fn ($v) => (float) $v)->all(),
                    'colors' => ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B', '#06B6D4', '#EC4899', '#8B5CF6', '#94A3B8']]],
            ],
            [
                'title' => 'Revenue by Payment Method',
                'type' => 'doughnut',
                'labels' => $byMethod->keys()->map(fn ($g) => ucfirst($g))->all(),
                'datasets' => [['label' => 'Revenue', 'data' => $byMethod->values()->map(fn ($v) => (float) $v)->all(),
                    'colors' => ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B']]],
            ],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'user', 'label' => 'User', 'sortable' => false],
            ['key' => 'description', 'label' => 'Description', 'sortable' => false],
            ['key' => 'gateway', 'label' => 'Method', 'sortable' => true],
            ['key' => 'amount', 'label' => 'Amount', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'paid_at', 'label' => 'Paid At', 'sortable' => true],
        ];
    }

    public function filterOptions(): array
    {
        return [
            'status' => array_combine(self::STATUSES, array_map('ucfirst', self::STATUSES)),
        ];
    }

    public function allowedFilters(): array
    {
        return ['status'];
    }

    protected function baseQuery(ReportRange $r, array $f): Builder
    {
        // Transactions created in the range; revenue figures above use paid_at.
        $q = Payment::query()
            ->with('user:id,name,email')
            ->whereBetween('created_at', [$r->from, $r->to]);

        if (!empty($f['status']) && in_array($f['status'], self::STATUSES, true)) {
            $q->where('status', $f['status']);
        }
        if (!empty($f['q'])) {
            $term = trim($f['q']);
            $q->where(function (Builder $w) use ($term) {
                $w->where('gateway_payment_id', 'like', "%{$term}%")
                    ->orWhere('gateway_order_id', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"));
            });
        }

        return $q;
    }

    protected function sortable(): array
    {
        return [
            'amount' => 'amount',
            'status' => 'status',
            'gateway' => 'gateway',
            'paid_at' => 'paid_at',
            'created_at' => 'created_at',
        ];
    }

    protected function mapRow($p): array
    {
        return [
            'user' => $p->user?->name ?? '—',
            'user_email' => $p->user?->email ?? '',
            'description' => $p->meta['description'] ?? 'Payment',
            'gateway' => ucfirst($p->gateway),
            'amount' => $p->currency . ' ' . number_format($p->amount, 2),
            'status' => ucfirst($p->status),
            'paid_at' => $p->paid_at?->format('M j, Y H:i') ?? '—',
        ];
    }

    protected function exportHeaders(): array
    {
        return ['User', 'Email', 'Description', 'Method', 'Amount', 'Status', 'Paid At'];
    }
}
