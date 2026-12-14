<?php

namespace App\Services\Reports;

use App\Models\Resume;
use App\Models\ResumeDownload;
use App\Models\ResumeTemplate;
use Illuminate\Database\Eloquent\Builder;

class ResumeReportService extends BaseReportService
{
    public function key(): string
    {
        return 'resumes';
    }

    public function summary(ReportRange $r): array
    {
        $inRange = Resume::whereBetween('resumes.created_at', [$r->from, $r->to]);
        $downloads = ResumeDownload::whereBetween('created_at', [$r->from, $r->to]);

        $freeTemplates = ResumeTemplate::where('is_premium', false)->count();
        $premiumTemplates = ResumeTemplate::where('is_premium', true)->count();

        $templateUsage = (clone $inRange)->whereNotNull('resume_template_id')
            ->join('resume_templates', 'resume_templates.id', '=', 'resumes.resume_template_id')
            ->selectRaw('resume_templates.is_premium, COUNT(*) c')->groupBy('resume_templates.is_premium')->pluck('c', 'is_premium');

        return [
            ['label' => 'Resumes Created', 'value' => (clone $inRange)->count(), 'icon' => 'bi-journal-text', 'color' => 'kpi-purple'],
            ['label' => 'Downloads', 'value' => (clone $downloads)->count(), 'icon' => 'bi-download', 'color' => 'kpi-blue'],
            ['label' => 'Unique Users', 'value' => (clone $inRange)->distinct('user_id')->count('user_id'), 'icon' => 'bi-people', 'color' => 'kpi-teal'],
            ['label' => 'Free Templates Available', 'value' => $freeTemplates, 'icon' => 'bi-grid', 'color' => 'kpi-green'],
            ['label' => 'Premium Templates', 'value' => $premiumTemplates, 'icon' => 'bi-gem', 'color' => 'kpi-amber'],
            ['label' => 'Free Template Usage', 'value' => (int) ($templateUsage[0] ?? 0), 'icon' => 'bi-file-earmark', 'color' => 'kpi-blue'],
            ['label' => 'Premium Template Usage', 'value' => (int) ($templateUsage[1] ?? 0), 'icon' => 'bi-stars', 'color' => 'kpi-purple'],
            ['label' => 'All-Time Resumes', 'value' => Resume::count(), 'icon' => 'bi-archive', 'color' => 'kpi-purple'],
        ];
    }

    public function charts(ReportRange $r): array
    {
        $expr = $r->bucketExpression('created_at');
        $trend = $this->dailyCounts($r, 'created_at', fn ($e) => Resume::whereBetween('created_at', [$r->from, $r->to])
            ->selectRaw("{$e} as bucket, COUNT(*) as total")->groupBy('bucket')->get());

        $downloads = $this->dailyCounts($r, 'created_at', fn ($e) => ResumeDownload::whereBetween('created_at', [$r->from, $r->to])
            ->selectRaw("{$e} as bucket, COUNT(*) as total")->groupBy('bucket')->get());

        $byTemplate = Resume::whereBetween('resumes.created_at', [$r->from, $r->to])
            ->join('resume_templates', 'resume_templates.id', '=', 'resumes.resume_template_id')
            ->selectRaw('resume_templates.name, COUNT(*) as total')
            ->groupBy('resume_templates.id', 'resume_templates.name')
            ->orderByDesc('total')->limit(8)->pluck('total', 'name');

        return [
            [
                'title' => 'Resume Creation Trend',
                'type' => 'line',
                'labels' => $trend['labels'],
                'datasets' => [['label' => 'Resumes Created', 'data' => $trend['data'], 'color' => '#7138E8']],
            ],
            [
                'title' => 'Downloads vs Creations',
                'type' => 'bar',
                'labels' => $trend['labels'],
                'datasets' => [
                    ['label' => 'Created', 'data' => $trend['data'], 'color' => '#7138E8'],
                    ['label' => 'Downloads', 'data' => $downloads['data'], 'color' => '#3B82F6'],
                ],
            ],
            [
                'title' => 'Most Popular Templates',
                'type' => 'horizontalBar',
                'labels' => $byTemplate->keys()->all(),
                'datasets' => [['label' => 'Resumes', 'data' => $byTemplate->values()->all(), 'color' => '#22C55E']],
            ],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'user', 'label' => 'User', 'sortable' => false],
            ['key' => 'title', 'label' => 'Resume', 'sortable' => true],
            ['key' => 'template', 'label' => 'Template', 'sortable' => false],
            ['key' => 'premium', 'label' => 'Premium', 'sortable' => false],
            ['key' => 'downloads', 'label' => 'Downloads', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Created', 'sortable' => true],
        ];
    }

    public function filterOptions(): array
    {
        return [
            'template_type' => ['free' => 'Free templates', 'premium' => 'Premium templates'],
        ];
    }

    public function allowedFilters(): array
    {
        return ['template_type'];
    }

    protected function baseQuery(ReportRange $r, array $f): Builder
    {
        $q = Resume::query()
            ->with(['user:id,name,email', 'template:id,name,is_premium'])
            ->withCount('downloads')
            ->whereBetween('resumes.created_at', [$r->from, $r->to]);

        if (($f['template_type'] ?? '') === 'premium') {
            $q->whereHas('template', fn ($t) => $t->where('is_premium', true));
        } elseif (($f['template_type'] ?? '') === 'free') {
            $q->where(fn ($w) => $w->whereHas('template', fn ($t) => $t->where('is_premium', false))->orWhereDoesntHave('template'));
        }
        if (!empty($f['q'])) {
            $term = trim($f['q']);
            $q->where(function (Builder $w) use ($term) {
                $w->where('title', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
            });
        }

        return $q;
    }

    protected function sortable(): array
    {
        return [
            'title' => 'title',
            'downloads' => 'downloads_count',
            'created_at' => 'created_at',
        ];
    }

    protected function mapRow($m): array
    {
        return [
            'user' => $m->user?->name ?? '—',
            'user_email' => $m->user?->email ?? '',
            'title' => $m->title,
            'template' => $m->template?->name ?? '—',
            'premium' => $m->template?->is_premium ? 'Yes' : 'No',
            'downloads' => $m->downloads_count,
            'created_at' => $m->created_at?->format('M j, Y'),
        ];
    }

    protected function exportHeaders(): array
    {
        return ['User', 'Email', 'Resume', 'Template', 'Premium', 'Downloads', 'Created'];
    }
}
