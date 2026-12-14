<?php

namespace App\Services\Reports;

use App\Models\Company;
use App\Models\JobApplication;
use Illuminate\Database\Eloquent\Builder;

class EmployerReportService extends BaseReportService
{
    public function key(): string
    {
        return 'top-employers';
    }

    public function summary(ReportRange $r): array
    {
        $apps = JobApplication::whereBetween('applied_at', [$r->from, $r->to])->count();
        $hired = JobApplication::whereBetween('applied_at', [$r->from, $r->to])
            ->whereIn('status', ['hired', 'offer_accepted'])->count();

        return [
            ['label' => 'Companies Tracked', 'value' => Company::count(), 'icon' => 'bi-building', 'color' => 'kpi-purple'],
            ['label' => 'Jobs Posted (Period)', 'value' => \App\Models\Job::whereBetween('created_at', [$r->from, $r->to])->count(), 'icon' => 'bi-briefcase', 'color' => 'kpi-blue'],
            ['label' => 'Applications Received', 'value' => $apps, 'icon' => 'bi-file-earmark-person', 'color' => 'kpi-teal'],
            ['label' => 'Verified Employers', 'value' => Company::where('verification_status', 'verified')->count(), 'icon' => 'bi-patch-check', 'color' => 'kpi-green'],
            ['label' => 'Featured Companies', 'value' => Company::where('is_featured', true)->count(), 'icon' => 'bi-star', 'color' => 'kpi-amber'],
            ['label' => 'Avg. Hiring Conversion', 'value' => $apps > 0 ? round(($hired / $apps) * 100, 1) . '%' : '—', 'icon' => 'bi-funnel', 'color' => 'kpi-green'],
        ];
    }

    public function charts(ReportRange $r): array
    {
        $top = Company::withCount('jobs')
            ->orderByDesc('jobs_count')->limit(10)->get();

        return [
            [
                'title' => 'Top 10 Employers by Job Postings',
                'type' => 'horizontalBar',
                'labels' => $top->pluck('name')->all(),
                'datasets' => [['label' => 'Jobs Posted', 'data' => $top->pluck('jobs_count')->all(), 'color' => '#7138E8']],
            ],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'rank', 'label' => '#', 'sortable' => false],
            ['key' => 'company', 'label' => 'Company', 'sortable' => true],
            ['key' => 'verification', 'label' => 'Verification', 'sortable' => true],
            ['key' => 'jobs_posted', 'label' => 'Jobs Posted', 'sortable' => true],
            ['key' => 'active_jobs', 'label' => 'Active Jobs', 'sortable' => true],
            ['key' => 'applications', 'label' => 'Applications', 'sortable' => true],
            ['key' => 'hired', 'label' => 'Hired', 'sortable' => true],
            ['key' => 'conversion', 'label' => 'Conversion', 'sortable' => false],
        ];
    }

    public function filterOptions(): array
    {
        return [
            'verification_status' => ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'],
        ];
    }

    public function allowedFilters(): array
    {
        return ['verification_status'];
    }

    protected function baseQuery(ReportRange $r, array $f): Builder
    {
        $appsSub = JobApplication::query()
            ->join('jobs', 'jobs.id', '=', 'job_applications.job_id')
            ->selectRaw('COUNT(*)')
            ->whereColumn('jobs.company_id', 'companies.id')
            ->whereBetween('job_applications.applied_at', [$r->from, $r->to]);

        $hiredSub = JobApplication::query()
            ->join('jobs', 'jobs.id', '=', 'job_applications.job_id')
            ->selectRaw('COUNT(*)')
            ->whereColumn('jobs.company_id', 'companies.id')
            ->whereBetween('job_applications.applied_at', [$r->from, $r->to])
            ->whereIn('job_applications.status', ['hired', 'offer_accepted']);

        $q = Company::query()
            ->select('companies.*')
            ->withCount(['jobs', 'activeJobs'])
            ->selectSub($appsSub, 'applications_total')
            ->selectSub($hiredSub, 'hired_total');

        if (!empty($f['verification_status']) && in_array($f['verification_status'], ['pending', 'verified', 'rejected'], true)) {
            $q->where('verification_status', $f['verification_status']);
        }
        $this->applySearch($q, $f['q'] ?? null, ['companies.name', 'companies.email', 'companies.website']);

        $sort = $f['sort'] ?? 'jobs_posted';
        $order = match ($sort) {
            'company' => 'name',
            'verification' => 'verification_status',
            'active_jobs' => 'active_jobs_count',
            'applications' => 'applications_total',
            'hired' => 'hired_total',
            default => 'jobs_count',
        };
        $dir = strtolower((string) ($f['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $q->orderBy($order, $dir);

        return $q;
    }

    protected function mapRow($c): array
    {
        $apps = (int) ($c->applications_total ?? 0);
        $hired = (int) ($c->hired_total ?? 0);

        return [
            'rank' => '',
            'company' => $c->name,
            'logo' => $c->logo,
            'verification' => ucfirst($c->verification_status),
            'jobs_posted' => $c->jobs_count,
            'active_jobs' => $c->active_jobs_count,
            'applications' => $apps,
            'hired' => $hired,
            'conversion' => $apps > 0 ? round(($hired / $apps) * 100, 1) . '%' : '—',
        ];
    }

    protected function exportHeaders(): array
    {
        return ['Rank', 'Company', 'Verification', 'Jobs Posted', 'Active Jobs', 'Applications', 'Hired', 'Conversion %'];
    }
}
