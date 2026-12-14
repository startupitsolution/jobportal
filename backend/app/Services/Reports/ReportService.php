<?php

namespace App\Services\Reports;

use Illuminate\Http\Request;

/**
 * Dispatches detailed report requests to the domain report services
 * and normalizes filters for safe server-side use.
 */
class ReportService
{
    public const REPORTS = [
        'user-registrations' => 'User Registration Report',
        'job-postings' => 'Job Postings Report',
        'applications' => 'Job Applications Report',
        'revenue' => 'Revenue & Payments Report',
        'companies' => 'Companies Report',
        'subscriptions' => 'Subscriptions Report',
        'top-employers' => 'Top Employers Report',
        'resumes' => 'Resume Builder Usage Report',
    ];

    private const SERVICES = [
        'user-registrations' => UserReportService::class,
        'job-postings' => JobReportService::class,
        'applications' => ApplicationReportService::class,
        'revenue' => RevenueReportService::class,
        'companies' => CompanyReportService::class,
        'subscriptions' => SubscriptionReportService::class,
        'top-employers' => EmployerReportService::class,
        'resumes' => ResumeReportService::class,
    ];

    public function service(string $type): BaseReportService
    {
        abort_unless(isset(self::SERVICES[$type]), 404);
        return app(self::SERVICES[$type]);
    }

    public function exists(string $type): bool
    {
        return isset(self::SERVICES[$type]);
    }

    public function titles(): array
    {
        return self::REPORTS;
    }

    /**
     * Whitelist + normalize incoming filter params for a report type.
     */
    public function filters(string $type, Request $request): array
    {
        $service = $this->service($type);
        $allowed = $service->allowedFilters();

        $filters = [
            'q' => mb_substr(trim((string) $request->input('q', '')), 0, 100),
            'sort' => null,
            'dir' => null,
        ];

        foreach ($allowed as $key) {
            $value = $request->input($key);
            if ($value === null || $value === '') {
                continue;
            }
            if ($key === 'status' && is_array($value)) {
                $filters[$key] = array_slice(array_map('strval', $value), 0, 20);
            } else {
                $filters[$key] = mb_substr((string) $value, 0, 100);
            }
        }

        // Sort keys are validated against the report's own sort handling.
        $sort = $request->input('sort');
        if (is_string($sort) && preg_match('/^[a-z_]{1,30}$/', $sort)) {
            $filters['sort'] = $sort;
        }
        $filters['dir'] = $request->input('dir') === 'asc' ? 'asc' : 'desc';

        return $filters;
    }

    /**
     * Everything the detail view needs.
     */
    public function detail(string $type, ReportRange $r, array $filters): array
    {
        $service = $this->service($type);

        return [
            'summary' => $service->summary($r),
            'charts' => $service->charts($r),
            'columns' => $service->columns(),
            'filter_options' => $service->filterOptions(),
            'rows' => $service->table($r, $filters),
        ];
    }

    /** @return array{0: array, 1: array} */
    public function export(string $type, ReportRange $r, array $filters): array
    {
        return $this->service($type)->exportRows($r, $filters);
    }
}
