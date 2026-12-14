<?php

namespace App\Services\Reports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UserReportService extends BaseReportService
{
    public function key(): string
    {
        return 'user-registrations';
    }

    public function summary(ReportRange $r): array
    {
        $inRange = User::whereBetween('created_at', [$r->from, $r->to]);

        return [
            ['label' => 'Total Users', 'value' => User::count(), 'icon' => 'bi-people', 'color' => 'kpi-purple'],
            ['label' => 'New Registrations', 'value' => (clone $inRange)->count(), 'icon' => 'bi-person-plus', 'color' => 'kpi-blue'],
            ['label' => 'Active Users', 'value' => User::where('status', 'active')->count(), 'icon' => 'bi-person-check', 'color' => 'kpi-green'],
            ['label' => 'Verified Users', 'value' => User::whereNotNull('email_verified_at')->count(), 'icon' => 'bi-patch-check', 'color' => 'kpi-teal'],
            ['label' => 'Blocked / Suspended', 'value' => User::whereIn('status', ['blocked', 'suspended'])->count(), 'icon' => 'bi-person-x', 'color' => 'kpi-red'],
            ['label' => 'Candidates', 'value' => (clone $inRange)->where('user_type', 'candidate')->count(), 'icon' => 'bi-person', 'color' => 'kpi-blue'],
            ['label' => 'Employers', 'value' => (clone $inRange)->where('user_type', 'employer')->count(), 'icon' => 'bi-person-badge', 'color' => 'kpi-amber'],
            ['label' => 'Admins', 'value' => (clone $inRange)->where('user_type', 'admin')->count(), 'icon' => 'bi-shield-lock', 'color' => 'kpi-purple'],
        ];
    }

    public function charts(ReportRange $r): array
    {
        $expr = $r->bucketExpression('created_at');
        $rows = User::whereBetween('created_at', [$r->from, $r->to])
            ->selectRaw("{$expr} as bucket, user_type, COUNT(*) as total")
            ->groupBy('bucket', 'user_type')->get();

        $labels = $r->bucketLabels();
        $index = array_flip($labels);
        $candidate = array_fill(0, count($labels), 0);
        $employer = array_fill(0, count($labels), 0);
        $total = array_fill(0, count($labels), 0);
        foreach ($rows as $row) {
            $i = $index[$row->bucket] ?? null;
            if ($i === null) continue;
            $total[$i] += (int) $row->total;
            if ($row->user_type === 'candidate') $candidate[$i] += (int) $row->total;
            if ($row->user_type === 'employer') $employer[$i] += (int) $row->total;
        }

        $locations = User::whereBetween('users.created_at', [$r->from, $r->to])
            ->join('candidate_profiles', 'candidate_profiles.user_id', '=', 'users.id')
            ->whereNotNull('candidate_profiles.current_location')
            ->where('candidate_profiles.current_location', '!=', '')
            ->selectRaw('candidate_profiles.current_location as name, COUNT(*) as total')
            ->groupBy('candidate_profiles.current_location')
            ->orderByDesc('total')->limit(8)->pluck('total', 'name');

        return [
            [
                'title' => 'Registration Trends',
                'type' => 'line',
                'labels' => array_map(fn ($k) => $r->bucketLabel($k), $labels),
                'datasets' => [
                    ['label' => 'Candidates', 'data' => $candidate, 'color' => '#3B82F6'],
                    ['label' => 'Employers', 'data' => $employer, 'color' => '#F59E0B'],
                    ['label' => 'Total', 'data' => $total, 'color' => '#7138E8'],
                ],
            ],
            [
                'title' => 'Location Distribution (Candidates)',
                'type' => 'doughnut',
                'labels' => $locations->keys()->all(),
                'datasets' => [[
                    'label' => 'Users',
                    'data' => $locations->values()->all(),
                    'colors' => ['#7138E8', '#3B82F6', '#22C55E', '#F59E0B', '#06B6D4', '#EC4899', '#8B5CF6', '#94A3B8'],
                ]],
            ],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'User', 'sortable' => true],
            ['key' => 'user_type', 'label' => 'Type', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'verified', 'label' => 'Verified', 'sortable' => false],
            ['key' => 'location', 'label' => 'Location', 'sortable' => false],
            ['key' => 'created_at', 'label' => 'Joined', 'sortable' => true],
            ['key' => 'last_login_at', 'label' => 'Last Login', 'sortable' => true],
        ];
    }

    public function filterOptions(): array
    {
        return [
            'user_type' => ['candidate' => 'Candidate', 'employer' => 'Employer', 'admin' => 'Admin'],
            'status' => ['active' => 'Active', 'pending' => 'Pending', 'suspended' => 'Suspended', 'blocked' => 'Blocked'],
        ];
    }

    public function allowedFilters(): array
    {
        return ['user_type', 'status'];
    }

    protected function baseQuery(ReportRange $r, array $f): Builder
    {
        $q = User::query()
            ->with('candidateProfile:id,user_id,current_location')
            ->whereBetween('created_at', [$r->from, $r->to]);

        if (!empty($f['user_type']) && in_array($f['user_type'], ['candidate', 'employer', 'admin'], true)) {
            $q->where('user_type', $f['user_type']);
        }
        if (!empty($f['status']) && in_array($f['status'], ['active', 'pending', 'suspended', 'blocked'], true)) {
            $q->where('status', $f['status']);
        }
        $this->applySearch($q, $f['q'] ?? null, ['name', 'email', 'phone']);

        return $q;
    }

    protected function sortable(): array
    {
        return [
            'name' => 'name',
            'user_type' => 'user_type',
            'status' => 'status',
            'created_at' => 'created_at',
            'last_login_at' => 'last_login_at',
        ];
    }

    protected function mapRow($u): array
    {
        return [
            'name' => $u->name,
            'email' => $u->email,
            'user_type' => ucfirst($u->user_type),
            'status' => ucfirst($u->status),
            'verified' => $u->email_verified_at ? 'Yes' : 'No',
            'location' => $u->candidateProfile?->current_location ?: '—',
            'created_at' => $u->created_at?->format('M j, Y'),
            'last_login_at' => $u->last_login_at?->diffForHumans() ?? 'Never',
        ];
    }

    protected function exportHeaders(): array
    {
        return ['Name', 'Email', 'Type', 'Status', 'Verified', 'Location', 'Joined', 'Last Login'];
    }
}
