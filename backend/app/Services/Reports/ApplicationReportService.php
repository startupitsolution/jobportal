<?php

namespace App\Services\Reports;

use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobOffer;
use Illuminate\Database\Eloquent\Builder;

class ApplicationReportService extends BaseReportService
{
    public function key(): string
    {
        return 'applications';
    }

    private const FUNNEL_STATUSES = [
        'shortlisted' => ['shortlisted', 'interview_scheduled', 'interview_completed', 'assessment', 'offered', 'offer_accepted', 'hired'],
        'interviewed' => ['interview_completed', 'assessment', 'offered', 'offer_accepted', 'hired'],
        'offered' => ['offered', 'offer_accepted', 'hired'],
        'hired' => ['hired', 'offer_accepted'],
    ];

    public function summary(ReportRange $r): array
    {
        $base = JobApplication::whereBetween('applied_at', [$r->from, $r->to]);
        $total = (clone $base)->count();
        $byStatus = (clone $base)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        $countIn = fn (array $statuses) => collect($statuses)->sum(fn ($s) => (int) ($byStatus[$s] ?? 0));

        return [
            ['label' => 'Total Applications', 'value' => $total, 'icon' => 'bi-file-earmark-person', 'color' => 'kpi-purple'],
            ['label' => 'Jobs Receiving Applications', 'value' => (clone $base)->distinct('job_id')->count('job_id'), 'icon' => 'bi-briefcase', 'color' => 'kpi-blue'],
            ['label' => 'Avg. per Job', 'value' => $total > 0 ? round($total / max(1, (clone $base)->distinct('job_id')->count('job_id')), 1) : 0, 'icon' => 'bi-bar-chart', 'color' => 'kpi-teal'],
            ['label' => 'Shortlisted', 'value' => $countIn(self::FUNNEL_STATUSES['shortlisted']), 'icon' => 'bi-star', 'color' => 'kpi-amber'],
            ['label' => 'Interviews', 'value' => Interview::whereBetween('created_at', [$r->from, $r->to])->count(), 'icon' => 'bi-camera-video', 'color' => 'kpi-blue'],
            ['label' => 'Offers Issued', 'value' => JobOffer::whereBetween('created_at', [$r->from, $r->to])->where('status', '!=', 'draft')->count(), 'icon' => 'bi-envelope-check', 'color' => 'kpi-green'],
            ['label' => 'Hired', 'value' => $countIn(self::FUNNEL_STATUSES['hired']), 'icon' => 'bi-person-check', 'color' => 'kpi-green'],
            ['label' => 'Conversion Rate', 'value' => ($total > 0 ? round(($countIn(self::FUNNEL_STATUSES['hired']) / $total) * 100, 1) . '%' : '0%'), 'icon' => 'bi-funnel', 'color' => 'kpi-purple'],
        ];
    }

    public function charts(ReportRange $r): array
    {
        $expr = $r->bucketExpression('applied_at');
        $trend = $this->dailyCounts($r, 'applied_at', fn ($e) => JobApplication::whereBetween('applied_at', [$r->from, $r->to])
            ->selectRaw("{$e} as bucket, COUNT(*) as total")->groupBy('bucket')->get());

        $byStatus = JobApplication::whereBetween('applied_at', [$r->from, $r->to])
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $statusLabels = [
            'applied' => 'Applied', 'in_review' => 'In Review', 'shortlisted' => 'Shortlisted',
            'interview_scheduled' => 'Interview Scheduled', 'interview_completed' => 'Interview Done',
            'assessment' => 'Assessment', 'offered' => 'Offered', 'offer_accepted' => 'Offer Accepted',
            'hired' => 'Hired', 'rejected' => 'Rejected', 'offer_declined' => 'Offer Declined', 'withdrawn' => 'Withdrawn',
        ];
        $palette = ['#3B82F6', '#8B5CF6', '#F59E0B', '#06B6D4', '#22C55E', '#EC4899', '#EF4444', '#94A3B8'];

        $labels = [];
        $data = [];
        $colors = [];
        foreach ($statusLabels as $status => $label) {
            $count = (int) ($byStatus[$status] ?? 0);
            if ($count > 0) {
                $labels[] = $label;
                $data[] = $count;
                $colors[] = $palette[count($labels) % count($palette)];
            }
        }

        $funnel = $this->funnelData($r);

        return [
            [
                'title' => 'Applications Over Time',
                'type' => 'line',
                'labels' => $trend['labels'],
                'datasets' => [['label' => 'Applications', 'data' => $trend['data'], 'color' => '#3B82F6']],
            ],
            [
                'title' => 'Status Distribution',
                'type' => 'doughnut',
                'labels' => $labels,
                'datasets' => [['label' => 'Applications', 'data' => $data, 'colors' => $colors]],
            ],
            [
                'title' => 'Recruitment Funnel',
                'type' => 'horizontalBar',
                'labels' => $funnel['labels'],
                'datasets' => [['label' => 'Applications', 'data' => $funnel['data'], 'color' => '#7138E8']],
            ],
        ];
    }

    private function funnelData(ReportRange $r): array
    {
        $base = JobApplication::whereBetween('applied_at', [$r->from, $r->to]);
        $total = (clone $base)->count();
        $reviewed = (clone $base)->where(fn ($q) => $q->whereNotNull('reviewed_at')->orWhereNotIn('status', ['applied', 'withdrawn']))->count();
        $shortlisted = (clone $base)->whereIn('status', self::FUNNEL_STATUSES['shortlisted'])->count();
        $interviewed = (clone $base)->whereIn('status', self::FUNNEL_STATUSES['interviewed'])->count();
        $offered = (clone $base)->whereIn('status', self::FUNNEL_STATUSES['offered'])->count();
        $hired = (clone $base)->whereIn('status', self::FUNNEL_STATUSES['hired'])->count();

        return [
            'labels' => ['Applied', 'Reviewed', 'Shortlisted', 'Interviewed', 'Offered', 'Hired'],
            'data' => [$total, $reviewed, $shortlisted, $interviewed, $offered, $hired],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'candidate', 'label' => 'Candidate', 'sortable' => false],
            ['key' => 'job', 'label' => 'Job', 'sortable' => false],
            ['key' => 'company', 'label' => 'Company', 'sortable' => false],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'applied_at', 'label' => 'Applied', 'sortable' => true],
        ];
    }

    public function filterOptions(): array
    {
        return [
            'status' => [
                'applied' => 'Applied', 'in_review' => 'In Review', 'shortlisted' => 'Shortlisted',
                'interview_scheduled' => 'Interview Scheduled', 'interview_completed' => 'Interview Completed',
                'assessment' => 'Assessment', 'offered' => 'Offered', 'offer_accepted' => 'Offer Accepted',
                'hired' => 'Hired', 'rejected' => 'Rejected', 'offer_declined' => 'Offer Declined', 'withdrawn' => 'Withdrawn',
            ],
        ];
    }

    public function allowedFilters(): array
    {
        return ['status'];
    }

    protected function baseQuery(ReportRange $r, array $f): Builder
    {
        $q = JobApplication::query()
            ->with(['candidate:id,name,email', 'job:id,title,company_id', 'job.company:id,name'])
            ->whereBetween('applied_at', [$r->from, $r->to]);

        if (!empty($f['status'])) {
            $statuses = (array) $f['status'];
            $valid = array_intersect($statuses, array_keys($this->filterOptions()['status']));
            if ($valid) {
                $q->whereIn('status', $valid);
            }
        }

        if (!empty($f['q'])) {
            $term = trim($f['q']);
            $q->where(function (Builder $w) use ($term) {
                $w->whereHas('candidate', fn ($c) => $c->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
                    ->orWhereHas('job', fn ($j) => $j->where('title', 'like', "%{$term}%"));
            });
        }

        return $q;
    }

    protected function sortable(): array
    {
        return [
            'status' => 'status',
            'applied_at' => 'applied_at',
        ];
    }

    protected function mapRow($a): array
    {
        return [
            'candidate' => $a->candidate?->name ?? '—',
            'candidate_email' => $a->candidate?->email ?? '',
            'job' => $a->job?->title ?? '—',
            'company' => $a->job?->company?->name ?? '—',
            'status' => ucwords(str_replace('_', ' ', $a->status)),
            'applied_at' => $a->applied_at?->format('M j, Y'),
        ];
    }

    protected function exportHeaders(): array
    {
        return ['Candidate', 'Candidate Email', 'Job', 'Company', 'Status', 'Applied'];
    }
}
