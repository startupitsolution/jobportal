<?php

namespace App\Services\Reports;

use App\Models\Job;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class JobReportService extends BaseReportService
{
    public function key(): string
    {
        return 'job-postings';
    }

    private const STATUSES = ['draft', 'pending', 'active', 'paused', 'closed', 'expired', 'rejected'];

    public function summary(ReportRange $r): array
    {
        $inRange = Job::whereBetween('created_at', [$r->from, $r->to]);
        $byStatus = (clone $inRange)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $count = fn (string $s) => (int) ($byStatus[$s] ?? 0);

        return [
            ['label' => 'Total Jobs', 'value' => $byStatus->sum(), 'icon' => 'bi-briefcase', 'color' => 'kpi-purple'],
            ['label' => 'Active', 'value' => $count('active'), 'icon' => 'bi-check-circle', 'color' => 'kpi-green'],
            ['label' => 'Pending Review', 'value' => $count('pending') + $count('draft'), 'icon' => 'bi-hourglass-split', 'color' => 'kpi-amber'],
            ['label' => 'Featured', 'value' => (clone $inRange)->where('is_featured', true)->count(), 'icon' => 'bi-star', 'color' => 'kpi-blue'],
            ['label' => 'Expired', 'value' => $count('expired'), 'icon' => 'bi-calendar-x', 'color' => 'kpi-red'],
            ['label' => 'Closed', 'value' => $count('closed'), 'icon' => 'bi-lock', 'color' => 'kpi-teal'],
            ['label' => 'Rejected', 'value' => $count('rejected'), 'icon' => 'bi-x-circle', 'color' => 'kpi-red'],
            ['label' => 'All-Time Jobs', 'value' => Job::count(), 'icon' => 'bi-archive', 'color' => 'kpi-purple'],
        ];
    }

    public function charts(ReportRange $r): array
    {
        $expr = $r->bucketExpression('created_at');
        $trend = $this->dailyCounts($r, 'created_at', fn ($e) => Job::whereBetween('created_at', [$r->from, $r->to])
            ->selectRaw("{$e} as bucket, COUNT(*) as total")->groupBy('bucket')->get());

        $byCategory = Job::whereBetween('jobs.created_at', [$r->from, $r->to])
            ->join('job_categories', 'job_categories.id', '=', 'jobs.job_category_id')
            ->selectRaw('job_categories.name, COUNT(*) as total')
            ->groupBy('job_categories.id', 'job_categories.name')
            ->orderByDesc('total')->limit(8)->pluck('total', 'name');

        $byLocation = Job::whereBetween('jobs.created_at', [$r->from, $r->to])
            ->whereNotNull('location_text')->where('location_text', '!=', '')
            ->selectRaw('location_text as name, COUNT(*) as total')
            ->groupBy('location_text')->orderByDesc('total')->limit(8)->pluck('total', 'name');

        $byStatus = Job::whereBetween('jobs.created_at', [$r->from, $r->to])
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            [
                'title' => 'Jobs Posted Over Time',
                'type' => 'bar',
                'labels' => $trend['labels'],
                'datasets' => [['label' => 'Jobs', 'data' => $trend['data'], 'color' => '#7138E8']],
            ],
            [
                'title' => 'Jobs by Category',
                'type' => 'doughnut',
                'labels' => $byCategory->keys()->all(),
                'datasets' => [['label' => 'Jobs', 'data' => $byCategory->values()->all(),
                    'colors' => ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B', '#06B6D4', '#EC4899', '#8B5CF6', '#94A3B8']]],
            ],
            [
                'title' => 'Top Locations',
                'type' => 'horizontalBar',
                'labels' => $byLocation->keys()->all(),
                'datasets' => [['label' => 'Jobs', 'data' => $byLocation->values()->all(), 'color' => '#3B82F6']],
            ],
            [
                'title' => 'Status Distribution',
                'type' => 'doughnut',
                'labels' => $byStatus->keys()->map(fn ($s) => ucfirst($s))->all(),
                'datasets' => [['label' => 'Jobs', 'data' => $byStatus->values()->all(),
                    'colors' => ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B', '#06B6D4', '#EF4444', '#94A3B8']]],
            ],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'title', 'label' => 'Job Title', 'sortable' => true],
            ['key' => 'company', 'label' => 'Company', 'sortable' => false],
            ['key' => 'category', 'label' => 'Category', 'sortable' => false],
            ['key' => 'location', 'label' => 'Location', 'sortable' => false],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'featured', 'label' => 'Featured', 'sortable' => false],
            ['key' => 'applications', 'label' => 'Applications', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Posted', 'sortable' => true],
        ];
    }

    public function filterOptions(): array
    {
        return [
            'status' => array_combine(self::STATUSES, array_map('ucfirst', self::STATUSES)),
            'featured' => ['1' => 'Featured only', '0' => 'Non-featured'],
        ];
    }

    public function allowedFilters(): array
    {
        return ['status', 'featured'];
    }

    protected function baseQuery(ReportRange $r, array $f): Builder
    {
        $q = Job::query()
            ->with(['company:id,name', 'category:id,name'])
            ->whereBetween('created_at', [$r->from, $r->to]);

        if (!empty($f['status']) && in_array($f['status'], self::STATUSES, true)) {
            $q->where('status', $f['status']);
        }
        if (isset($f['featured']) && $f['featured'] !== '' && $f['featured'] !== null) {
            $q->where('is_featured', (bool) $f['featured']);
        }
        if (!empty($f['q'])) {
            $term = trim($f['q']);
            $q->where(function (Builder $w) use ($term) {
                $w->where('jobs.title', 'like', "%{$term}%")
                    ->orWhere('jobs.location_text', 'like', "%{$term}%")
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$term}%"));
            });
        }

        return $q;
    }

    protected function sortable(): array
    {
        return [
            'title' => 'title',
            'status' => 'status',
            'applications' => 'applications_count',
            'created_at' => 'created_at',
        ];
    }

    protected function mapRow($j): array
    {
        return [
            'title' => $j->title,
            'company' => $j->company?->name ?? '—',
            'category' => $j->category?->name ?? '—',
            'location' => $j->location_text ?: '—',
            'status' => ucfirst($j->status),
            'featured' => $j->is_featured ? 'Yes' : 'No',
            'applications' => $j->applications_count,
            'created_at' => $j->created_at?->format('M j, Y'),
        ];
    }

    protected function exportHeaders(): array
    {
        return ['Title', 'Company', 'Category', 'Location', 'Status', 'Featured', 'Applications', 'Posted'];
    }
}
