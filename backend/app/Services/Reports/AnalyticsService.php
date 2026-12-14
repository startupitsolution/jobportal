<?php

namespace App\Services\Reports;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Resume;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aggregates KPI metrics and chart datasets for the admin
 * Reports & Analytics dashboard. All values are computed from
 * the database for a given ReportRange and cached briefly.
 */
class AnalyticsService
{
    private const TTL = 300;

    /**
     * The eight headline KPI cards.
     */
    public function kpis(ReportRange $r, bool $compare = true): array
    {
        return Cache::remember($r->cacheKey('kpis.' . (int) $compare), self::TTL, function () use ($r, $compare) {
            $spark = fn (callable $counter) => $this->sparkline($counter, $r);

            return [
                $this->kpi('registrations', 'Total User Registrations', 'bi-person-plus', 'kpi-purple',
                    fn () => $this->countBetween(User::class, 'created_at', $r),
                    fn () => $this->countBetween(User::class, 'created_at', $r, true),
                    $spark(fn ($f, $t) => User::whereBetween('created_at', [$f, $t])->count()),
                    'admin.reports.show', 'user-registrations', false, $compare),
                $this->kpi('job_seekers', 'Total Job Seekers', 'bi-person-workspace', 'kpi-blue',
                    fn () => $this->countBetween(User::class, 'created_at', $r, false, ['user_type' => 'candidate']),
                    fn () => $this->countBetween(User::class, 'created_at', $r, true, ['user_type' => 'candidate']),
                    $spark(fn ($f, $t) => User::where('user_type', 'candidate')->whereBetween('created_at', [$f, $t])->count()),
                    'admin.reports.show', 'user-registrations', false, $compare),
                $this->kpi('employers', 'Total Employers', 'bi-person-badge', 'kpi-teal',
                    fn () => $this->countBetween(User::class, 'created_at', $r, false, ['user_type' => 'employer']),
                    fn () => $this->countBetween(User::class, 'created_at', $r, true, ['user_type' => 'employer']),
                    $spark(fn ($f, $t) => User::where('user_type', 'employer')->whereBetween('created_at', [$f, $t])->count()),
                    'admin.reports.show', 'user-registrations', false, $compare),
                $this->kpi('job_postings', 'Total Job Postings', 'bi-briefcase', 'kpi-amber',
                    fn () => $this->countBetween(Job::class, 'created_at', $r),
                    fn () => $this->countBetween(Job::class, 'created_at', $r, true),
                    $spark(fn ($f, $t) => Job::whereBetween('created_at', [$f, $t])->count()),
                    'admin.reports.show', 'job-postings', false, $compare),
                $this->kpi('applications', 'Total Applications', 'bi-file-earmark-person', 'kpi-green',
                    fn () => $this->countBetween(JobApplication::class, 'applied_at', $r),
                    fn () => $this->countBetween(JobApplication::class, 'applied_at', $r, true),
                    $spark(fn ($f, $t) => JobApplication::whereBetween('applied_at', [$f, $t])->count()),
                    'admin.reports.show', 'applications', false, $compare),
                $this->kpi('revenue', 'Total Revenue', 'bi-currency-dollar', 'kpi-purple',
                    fn () => $this->paidRevenue($r->from, $r->to),
                    fn () => $this->paidRevenue($r->previousFrom, $r->previousTo),
                    $spark(fn ($f, $t) => (float) Payment::where('status', 'paid')->whereBetween('paid_at', [$f, $t])->sum('amount')),
                    'admin.reports.show', 'revenue', true, $compare),
                $this->kpi('active_subscriptions', 'Active Subscriptions', 'bi-gem', 'kpi-blue',
                    fn () => $this->activeSubscriptions($r->from, $r->to),
                    fn () => $this->activeSubscriptions($r->previousFrom, $r->previousTo),
                    $spark(fn ($f, $t) => Subscription::where('status', 'active')->where('starts_at', '<=', $t)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $f))->count()),
                    'admin.reports.show', 'subscriptions', false, $compare),
                $this->kpi('resume_usage', 'Resume Builder Usage', 'bi-journal-text', 'kpi-teal',
                    fn () => $this->countBetween(Resume::class, 'created_at', $r),
                    fn () => $this->countBetween(Resume::class, 'created_at', $r, true),
                    $spark(fn ($f, $t) => Resume::whereBetween('created_at', [$f, $t])->count()),
                    'admin.reports.show', 'resumes', false, $compare),
            ];
        });
    }

    /**
     * All chart datasets for the index page.
     */
    public function charts(ReportRange $r): array
    {
        return Cache::remember($r->cacheKey('charts'), self::TTL, function () use ($r) {
            return [
                'registrationTrends' => $this->registrationTrends($r),
                'jobTrends' => $this->jobTrends($r),
                'revenueTrends' => $this->revenueTrends($r),
                'applicationStatus' => $this->applicationStatus($r),
                'funnel' => $this->recruitmentFunnel($r),
                'userDistribution' => $this->userDistribution($r),
                'popularCategories' => $this->popularCategories($r),
                'subscriptionPerformance' => $this->subscriptionPerformance($r),
            ];
        });
    }

    // ── KPI helpers ────────────────────────────────────────────────

    private function kpi(string $key, string $label, string $icon, string $color, callable $current, callable $previous, array $spark, string $route, string $report, bool $money = false, bool $compare = true): array
    {
        $cur = $current();
        $prev = $compare ? $previous() : 0;

        $growth = null;
        $direction = 'flat';
        if ($prev > 0) {
            $growth = round((($cur - $prev) / $prev) * 100, 1);
            $direction = $cur > $prev ? 'up' : ($cur < $prev ? 'down' : 'flat');
        } elseif ($cur > 0) {
            $direction = 'up';
        }

        return [
            'key' => $key,
            'label' => $label,
            'icon' => $icon,
            'color' => $color,
            'value' => $money ? '$' . number_format($cur, 2) : number_format($cur),
            'raw_value' => $cur,
            'growth' => $compare ? $growth : null,
            'direction' => $direction,
            'has_previous' => $compare && $prev > 0,
            'spark' => $spark,
            'report_url' => route($route, $report),
        ];
    }

    private function countBetween(string $model, string $column, ReportRange $r, bool $previous = false, array $wheres = []): int
    {
        $q = $model::query();
        foreach ($wheres as $col => $val) {
            $q->where($col, $val);
        }
        [$f, $t] = $previous ? [$r->previousFrom, $r->previousTo] : [$r->from, $r->to];
        return $q->whereBetween($column, [$f, $t])->count();
    }

    private function paidRevenue($from, $to): float
    {
        return (float) Payment::where('status', 'paid')->whereBetween('paid_at', [$from, $to])->sum('amount');
    }

    private function activeSubscriptions($from, $to): int
    {
        return Subscription::where('status', 'active')
            ->where('starts_at', '<=', $to)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $from))
            ->count();
    }

    /**
     * Daily (or monthly) sparkline values across the range.
     */
    private function sparkline(callable $counter, ReportRange $r): array
    {
        $labels = $r->bucketLabels();
        if ($r->bucket() === 'month') {
            // For long ranges, sample per-month totals via grouped query.
            return $this->bucketedSeries($counter, $r);
        }
        $values = [];
        foreach ($labels as $day) {
            $d = Carbon::parse($day);
            $values[] = $counter($d->copy()->startOfDay(), $d->copy()->endOfDay());
        }
        return $values;
    }

    private function bucketedSeries(callable $counter, ReportRange $r): array
    {
        // Fallback: evaluate counter per bucket window.
        $values = [];
        $cursor = $r->from->copy()->startOfMonth();
        while ($cursor->lte($r->to)) {
            $end = $cursor->copy()->endOfMonth()->min($r->to);
            $values[] = $counter($cursor->copy()->startOfMonth()->max($r->from), $end);
            $cursor->addMonth();
        }
        return $values;
    }

    // ── Charts ────────────────────────────────────────────────────

    private function registrationTrends(ReportRange $r): array
    {
        $expr = $r->bucketExpression('created_at');
        $rows = User::whereBetween('created_at', [$r->from, $r->to])
            ->selectRaw("{$expr} as bucket, user_type, COUNT(*) as total")
            ->groupBy('bucket', 'user_type')->get();

        $labels = $r->bucketLabels();
        $candidate = array_fill(0, count($labels), 0);
        $employer = array_fill(0, count($labels), 0);
        $total = array_fill(0, count($labels), 0);
        $index = array_flip($labels);

        foreach ($rows as $row) {
            $i = $index[$row->bucket] ?? null;
            if ($i === null) continue;
            $total[$i] += (int) $row->total;
            if ($row->user_type === 'candidate') $candidate[$i] += (int) $row->total;
            if ($row->user_type === 'employer') $employer[$i] += (int) $row->total;
        }

        $display = array_map(fn ($k) => $r->bucketLabel($k), $labels);

        return [
            'labels' => $display,
            'datasets' => [
                ['label' => 'Candidates', 'data' => $candidate, 'color' => '#3B82F6'],
                ['label' => 'Employers', 'data' => $employer, 'color' => '#F59E0B'],
                ['label' => 'Total', 'data' => $total, 'color' => '#7138E8'],
            ],
        ];
    }

    private function jobTrends(ReportRange $r): array
    {
        $expr = $r->bucketExpression('created_at');
        $labels = $r->bucketLabels();
        $index = array_flip($labels);
        $zero = fn () => array_fill(0, count($labels), 0);

        $jobs = $zero();
        foreach (Job::whereBetween('created_at', [$r->from, $r->to])
            ->selectRaw("{$expr} as bucket, COUNT(*) as total")->groupBy('bucket')->get() as $row) {
            if (isset($index[$row->bucket])) $jobs[$index[$row->bucket]] = (int) $row->total;
        }

        $apps = $zero();
        $appExpr = $r->bucketExpression('applied_at');
        foreach (JobApplication::whereBetween('applied_at', [$r->from, $r->to])
            ->selectRaw("{$appExpr} as bucket, COUNT(*) as total")->groupBy('bucket')->get() as $row) {
            if (isset($index[$row->bucket])) $apps[$index[$row->bucket]] = (int) $row->total;
        }

        $hired = $zero();
        foreach (JobApplication::where('status', 'hired')->whereBetween('applied_at', [$r->from, $r->to])
            ->selectRaw("{$appExpr} as bucket, COUNT(*) as total")->groupBy('bucket')->get() as $row) {
            if (isset($index[$row->bucket])) $hired[$index[$row->bucket]] = (int) $row->total;
        }

        return [
            'labels' => array_map(fn ($k) => $r->bucketLabel($k), $labels),
            'datasets' => [
                ['label' => 'Jobs Posted', 'data' => $jobs, 'color' => '#7138E8'],
                ['label' => 'Applications', 'data' => $apps, 'color' => '#3B82F6'],
                ['label' => 'Candidates Hired', 'data' => $hired, 'color' => '#22C55E'],
            ],
        ];
    }

    private function revenueTrends(ReportRange $r): array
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

        // Revenue by payable source (only implemented sources shown)
        $sources = Payment::where('status', 'paid')->whereBetween('paid_at', [$r->from, $r->to])
            ->selectRaw('payable_type, SUM(amount) as total')
            ->groupBy('payable_type')->pluck('total', 'payable_type');
        $sourceLabels = $sources->keys()->map(fn ($t) => class_basename($t ?? 'other') === 'SubscriptionPlan' ? 'Subscriptions' : (class_basename($t ?? 'other') ?: 'Other'))->values()->all();
        $sourceValues = $sources->values()->map(fn ($v) => (float) $v)->all();

        return [
            'labels' => array_map(fn ($k) => $r->bucketLabel($k), $labels),
            'datasets' => [
                ['label' => 'Gross Revenue', 'data' => $gross, 'color' => '#7138E8', 'type' => 'bar'],
                ['label' => 'Refunds', 'data' => $refunds, 'color' => '#EF4444', 'type' => 'bar'],
                ['label' => 'Net Revenue', 'data' => $net, 'color' => '#3B82F6', 'type' => 'line'],
            ],
            'sources' => ['labels' => $sourceLabels, 'data' => $sourceValues],
        ];
    }

    private function applicationStatus(ReportRange $r): array
    {
        $rows = JobApplication::whereBetween('applied_at', [$r->from, $r->to])
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $map = [
            'applied' => 'Applied',
            'in_review' => 'In Review',
            'shortlisted' => 'Shortlisted',
            'interview_scheduled' => 'Interview',
            'interview_completed' => 'Interview',
            'assessment' => 'Interview',
            'offered' => 'Offered',
            'offer_accepted' => 'Hired',
            'hired' => 'Hired',
            'rejected' => 'Rejected',
            'offer_declined' => 'Rejected',
            'withdrawn' => 'Withdrawn',
        ];

        $labels = [];
        $data = [];
        $colors = ['#3B82F6', '#8B5CF6', '#F59E0B', '#06B6D4', '#22C55E', '#EF4444', '#94A3B8'];
        $i = 0;
        foreach ($map as $status => $label) {
            $count = (int) ($rows[$status] ?? 0);
            if ($count === 0) continue;
            // merge duplicate display labels
            $key = array_search($label, $labels, true);
            if ($key === false) {
                $labels[] = $label;
                $data[] = $count;
            } else {
                $data[$key] += $count;
            }
        }

        return [
            'labels' => $labels,
            'data' => $data,
            'colors' => array_slice($colors, 0, count($labels)),
            'total' => array_sum($data),
        ];
    }

    private function recruitmentFunnel(ReportRange $r): array
    {
        $base = JobApplication::whereBetween('applied_at', [$r->from, $r->to]);
        $total = (clone $base)->count();
        $reviewed = (clone $base)->where(fn ($q) => $q->whereNotNull('reviewed_at')->orWhereNotIn('status', ['applied', 'withdrawn']))->count();
        $shortlisted = (clone $base)->whereIn('status', ['shortlisted', 'interview_scheduled', 'interview_completed', 'assessment', 'offered', 'offer_accepted', 'hired'])->count();
        $interviewed = (clone $base)->whereIn('status', ['interview_completed', 'assessment', 'offered', 'offer_accepted', 'hired'])->count();
        $offered = (clone $base)->whereIn('status', ['offered', 'offer_accepted', 'hired'])->count();
        $hired = (clone $base)->whereIn('status', ['hired', 'offer_accepted'])->count();

        return [
            'labels' => ['Applications', 'Reviewed', 'Shortlisted', 'Interviewed', 'Offered', 'Hired'],
            'data' => [$total, $reviewed, $shortlisted, $interviewed, $offered, $hired],
        ];
    }

    private function userDistribution(ReportRange $r): array
    {
        $rows = User::whereBetween('created_at', [$r->from, $r->to])
            ->selectRaw('user_type, COUNT(*) as total')->groupBy('user_type')->pluck('total', 'user_type');

        $labels = [];
        $data = [];
        $colors = [];
        $map = ['candidate' => ['Candidates', '#3B82F6'], 'employer' => ['Employers', '#F59E0B'], 'admin' => ['Admins', '#7138E8']];
        foreach ($map as $type => [$label, $color]) {
            $count = (int) ($rows[$type] ?? 0);
            if ($count > 0) {
                $labels[] = $label;
                $data[] = $count;
                $colors[] = $color;
            }
        }

        return ['labels' => $labels, 'data' => $data, 'colors' => $colors];
    }

    private function popularCategories(ReportRange $r): array
    {
        $rows = JobCategory::query()
            ->leftJoin('jobs', function ($j) use ($r) {
                $j->on('jobs.job_category_id', '=', 'job_categories.id')
                    ->whereNull('jobs.deleted_at')
                    ->whereBetween('jobs.created_at', [$r->from, $r->to]);
            })
            ->leftJoin('job_applications', function ($j) use ($r) {
                $j->on('job_applications.job_id', '=', 'jobs.id')
                    ->whereBetween('job_applications.applied_at', [$r->from, $r->to]);
            })
            ->select('job_categories.name',
                DB::raw('COUNT(DISTINCT jobs.id) as jobs_count'),
                DB::raw('COUNT(DISTINCT job_applications.id) as applications_count'))
            ->groupBy('job_categories.id', 'job_categories.name')
            ->havingRaw('(jobs_count > 0 OR applications_count > 0)')
            ->orderByDesc('applications_count')->orderByDesc('jobs_count')
            ->limit(10)->get();

        return [
            'labels' => $rows->pluck('name')->all(),
            'jobs' => $rows->pluck('jobs_count')->map(fn ($v) => (int) $v)->all(),
            'applications' => $rows->pluck('applications_count')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function subscriptionPerformance(ReportRange $r): array
    {
        $rows = Subscription::with('plan')
            ->whereBetween('created_at', [$r->from, $r->to])
            ->get()
            ->groupBy(fn ($s) => $s->plan?->name ?? 'Unknown');

        $statuses = ['active', 'trialing', 'expired', 'cancelled', 'pending', 'failed'];
        $labels = $rows->keys()->values()->all();
        $datasets = [];
        $palette = ['#22C55E', '#3B82F6', '#F59E0B', '#EF4444', '#8B5CF6', '#94A3B8'];

        foreach ($statuses as $i => $status) {
            $datasets[] = [
                'label' => ucfirst($status),
                'data' => $rows->map(fn ($group) => $group->where('status', $status)->count())->values()->all(),
                'color' => $palette[$i % count($palette)],
            ];
        }

        return ['labels' => $labels, 'datasets' => $datasets];
    }
}
