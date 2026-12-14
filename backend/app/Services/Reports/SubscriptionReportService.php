<?php

namespace App\Services\Reports;

use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionReportService extends BaseReportService
{
    public function key(): string
    {
        return 'subscriptions';
    }

    private const STATUSES = ['pending', 'trialing', 'active', 'cancelled', 'expired', 'failed'];

    public function summary(ReportRange $r): array
    {
        $inRange = Subscription::whereBetween('created_at', [$r->from, $r->to]);
        $byStatus = (clone $inRange)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $count = fn (string $s) => (int) ($byStatus[$s] ?? 0);
        $total = $byStatus->sum();
        $ended = $count('expired') + $count('cancelled');

        $renewed = Subscription::where('status', 'active')
            ->whereBetween('created_at', [$r->from, $r->to])
            ->where('amount_paid', '>', 0)->count();

        return [
            ['label' => 'New Subscriptions', 'value' => $total, 'icon' => 'bi-plus-circle', 'color' => 'kpi-purple'],
            ['label' => 'Active Now', 'value' => Subscription::where('status', 'active')->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))->count(), 'icon' => 'bi-check-circle', 'color' => 'kpi-green'],
            ['label' => 'Trialing', 'value' => $count('trialing'), 'icon' => 'bi-clock', 'color' => 'kpi-blue'],
            ['label' => 'Expired', 'value' => $count('expired'), 'icon' => 'bi-calendar-x', 'color' => 'kpi-amber'],
            ['label' => 'Cancelled', 'value' => $count('cancelled'), 'icon' => 'bi-x-circle', 'color' => 'kpi-red'],
            ['label' => 'Renewal Rate', 'value' => $total > 0 ? round(($renewed / max(1, $total)) * 100, 1) . '%' : '—', 'icon' => 'bi-arrow-repeat', 'color' => 'kpi-teal'],
            ['label' => 'Revenue (Paid)', 'value' => '$' . number_format((float) (clone $inRange)->sum('amount_paid'), 2), 'icon' => 'bi-currency-dollar', 'color' => 'kpi-green'],
            ['label' => 'Upcoming Expirations', 'value' => Subscription::where('status', 'active')->whereBetween('ends_at', [now(), now()->addDays(30)])->count(), 'icon' => 'bi-alarm', 'color' => 'kpi-amber'],
        ];
    }

    public function charts(ReportRange $r): array
    {
        $byPlan = Subscription::with('plan')
            ->whereBetween('created_at', [$r->from, $r->to])
            ->get()
            ->groupBy(fn ($s) => $s->plan?->name ?? 'Unknown');

        $statuses = ['active', 'trialing', 'expired', 'cancelled', 'pending', 'failed'];
        $palette = ['#22C55E', '#3B82F6', '#F59E0B', '#EF4444', '#8B5CF6', '#94A3B8'];
        $datasets = [];
        foreach ($statuses as $i => $status) {
            $datasets[] = [
                'label' => ucfirst($status),
                'data' => $byPlan->map(fn ($g) => $g->where('status', $status)->count())->values()->all(),
                'color' => $palette[$i % count($palette)],
            ];
        }

        $revenueByPlan = Subscription::join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')
            ->whereBetween('subscriptions.created_at', [$r->from, $r->to])
            ->selectRaw('subscription_plans.name, SUM(subscriptions.amount_paid) as total')
            ->groupBy('subscription_plans.id', 'subscription_plans.name')
            ->orderByDesc('total')->limit(8)->pluck('total', 'name');

        return [
            [
                'title' => 'Subscriptions by Plan & Status',
                'type' => 'bar',
                'stacked' => true,
                'labels' => $byPlan->keys()->values()->all(),
                'datasets' => $datasets,
            ],
            [
                'title' => 'Revenue by Plan',
                'type' => 'doughnut',
                'labels' => $revenueByPlan->keys()->all(),
                'datasets' => [['label' => 'Revenue', 'data' => $revenueByPlan->values()->map(fn ($v) => (float) $v)->all(),
                    'colors' => ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B', '#06B6D4', '#EC4899', '#8B5CF6', '#94A3B8']]],
            ],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'user', 'label' => 'User', 'sortable' => false],
            ['key' => 'plan', 'label' => 'Plan', 'sortable' => false],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'starts_at', 'label' => 'Starts', 'sortable' => true],
            ['key' => 'ends_at', 'label' => 'Ends', 'sortable' => true],
            ['key' => 'amount_paid', 'label' => 'Amount Paid', 'sortable' => true],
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
        $q = Subscription::query()
            ->with(['user:id,name,email', 'plan:id,name'])
            ->whereBetween('created_at', [$r->from, $r->to]);

        if (!empty($f['status']) && in_array($f['status'], self::STATUSES, true)) {
            $q->where('status', $f['status']);
        }
        if (!empty($f['q'])) {
            $term = trim($f['q']);
            $q->where(function (Builder $w) use ($term) {
                $w->whereHas('user', fn ($u) => $u->where('email', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"))
                    ->orWhereHas('plan', fn ($p) => $p->where('name', 'like', "%{$term}%"));
            });
        }

        return $q;
    }

    protected function sortable(): array
    {
        return [
            'status' => 'status',
            'starts_at' => 'starts_at',
            'ends_at' => 'ends_at',
            'amount_paid' => 'amount_paid',
            'created_at' => 'created_at',
        ];
    }

    protected function mapRow($s): array
    {
        return [
            'user' => $s->user?->name ?? '—',
            'user_email' => $s->user?->email ?? '',
            'plan' => $s->plan?->name ?? '—',
            'status' => ucfirst($s->status),
            'starts_at' => $s->starts_at?->format('M j, Y') ?? '—',
            'ends_at' => $s->ends_at?->format('M j, Y') ?? '—',
            'amount_paid' => '₹' . number_format($s->amount_paid, 2),
        ];
    }

    protected function exportHeaders(): array
    {
        return ['User', 'Email', 'Plan', 'Status', 'Starts', 'Ends', 'Amount Paid'];
    }
}
