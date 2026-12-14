<?php

namespace App\Services\Reports;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;

class CompanyReportService extends BaseReportService
{
    public function key(): string
    {
        return 'companies';
    }

    public function summary(ReportRange $r): array
    {
        $inRange = Company::whereBetween('created_at', [$r->from, $r->to]);

        return [
            ['label' => 'Total Companies', 'value' => Company::count(), 'icon' => 'bi-building', 'color' => 'kpi-purple'],
            ['label' => 'New This Period', 'value' => (clone $inRange)->count(), 'icon' => 'bi-building-add', 'color' => 'kpi-blue'],
            ['label' => 'Verified', 'value' => Company::where('verification_status', 'verified')->count(), 'icon' => 'bi-patch-check', 'color' => 'kpi-green'],
            ['label' => 'Pending Verification', 'value' => Company::where('verification_status', 'pending')->count(), 'icon' => 'bi-hourglass', 'color' => 'kpi-amber'],
            ['label' => 'Active', 'value' => Company::where('status', 'active')->count(), 'icon' => 'bi-play-circle', 'color' => 'kpi-teal'],
            ['label' => 'Suspended', 'value' => Company::where('status', 'suspended')->count(), 'icon' => 'bi-pause-circle', 'color' => 'kpi-red'],
            ['label' => 'Featured', 'value' => Company::where('is_featured', true)->count(), 'icon' => 'bi-star', 'color' => 'kpi-amber'],
            ['label' => 'With Active Jobs', 'value' => Company::whereHas('activeJobs')->count(), 'icon' => 'bi-briefcase', 'color' => 'kpi-blue'],
        ];
    }

    public function charts(ReportRange $r): array
    {
        $expr = $r->bucketExpression('created_at');
        $trend = $this->dailyCounts($r, 'created_at', fn ($e) => Company::whereBetween('created_at', [$r->from, $r->to])
            ->selectRaw("{$e} as bucket, COUNT(*) as total")->groupBy('bucket')->get());

        $byIndustry = Company::whereBetween('companies.created_at', [$r->from, $r->to])
            ->join('industries', 'industries.id', '=', 'companies.industry_id')
            ->selectRaw('industries.name, COUNT(*) as total')
            ->groupBy('industries.id', 'industries.name')->orderByDesc('total')->limit(8)
            ->pluck('total', 'name');

        $byVerification = Company::whereBetween('companies.created_at', [$r->from, $r->to])
            ->selectRaw('verification_status, COUNT(*) as total')->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        return [
            [
                'title' => 'New Companies Over Time',
                'type' => 'bar',
                'labels' => $trend['labels'],
                'datasets' => [['label' => 'Companies', 'data' => $trend['data'], 'color' => '#7138E8']],
            ],
            [
                'title' => 'By Industry',
                'type' => 'doughnut',
                'labels' => $byIndustry->keys()->all(),
                'datasets' => [['label' => 'Companies', 'data' => $byIndustry->values()->all(),
                    'colors' => ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B', '#06B6D4', '#EC4899', '#8B5CF6', '#94A3B8']]],
            ],
            [
                'title' => 'Verification Status',
                'type' => 'doughnut',
                'labels' => $byVerification->keys()->map(fn ($s) => ucfirst($s))->all(),
                'datasets' => [['label' => 'Companies', 'data' => $byVerification->values()->all(),
                    'colors' => ['#22C55E', '#F59E0B', '#EF4444', '#94A3B8']]],
            ],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Company', 'sortable' => true],
            ['key' => 'industry', 'label' => 'Industry', 'sortable' => false],
            ['key' => 'verification', 'label' => 'Verification', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'jobs', 'label' => 'Jobs', 'sortable' => false],
            ['key' => 'created_at', 'label' => 'Registered', 'sortable' => true],
        ];
    }

    public function filterOptions(): array
    {
        return [
            'verification_status' => ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'],
            'status' => ['active' => 'Active', 'suspended' => 'Suspended', 'inactive' => 'Inactive'],
        ];
    }

    public function allowedFilters(): array
    {
        return ['verification_status', 'status'];
    }

    protected function baseQuery(ReportRange $r, array $f): Builder
    {
        $q = Company::query()
            ->with(['industry:id,name'])
            ->withCount('jobs')
            ->whereBetween('created_at', [$r->from, $r->to]);

        if (!empty($f['verification_status']) && in_array($f['verification_status'], ['pending', 'verified', 'rejected'], true)) {
            $q->where('verification_status', $f['verification_status']);
        }
        if (!empty($f['status']) && in_array($f['status'], ['active', 'suspended', 'inactive'], true)) {
            $q->where('status', $f['status']);
        }
        $this->applySearch($q, $f['q'] ?? null, ['name', 'email', 'website', 'headquarters']);

        return $q;
    }

    protected function sortable(): array
    {
        return [
            'name' => 'name',
            'verification_status' => 'verification_status',
            'status' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function mapRow($c): array
    {
        return [
            'name' => $c->name,
            'industry' => $c->industry?->name ?? '—',
            'verification' => ucfirst($c->verification_status),
            'status' => ucfirst($c->status),
            'jobs' => $c->jobs_count,
            'created_at' => $c->created_at?->format('M j, Y'),
        ];
    }

    protected function exportHeaders(): array
    {
        return ['Company', 'Industry', 'Verification', 'Status', 'Jobs', 'Registered'];
    }
}
