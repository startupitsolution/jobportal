<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Payment;
use App\Models\PendingTask;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'candidates' => User::where('user_type', 'candidate')->count(),
            'employers' => User::where('user_type', 'employer')->count(),
            'companies' => Company::count(),
            'verified_companies' => Company::where('verification_status', 'verified')->count(),
            'total_jobs' => Job::count(),
            'active_jobs' => Job::where('status', 'active')->count(),
            'pending_jobs' => Job::where('status', 'pending')->count(),
            'applications' => JobApplication::count(),
            'placements' => JobApplication::where('status', 'offered')->count(),
            'active_subs' => \App\Models\Subscription::where('status', 'active')->count(),
            'revenue' => Payment::where('status', 'paid')->sum('amount'),
            'revenue_month' => Payment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
        ];

        // Period-over-period deltas (last 30 days vs the previous 30 days)
        $last30 = now()->subDays(30);
        $prev30 = now()->subDays(60);
        $delta = fn (int|float $cur, int|float $prev) => $prev > 0
            ? round(($cur - $prev) / $prev * 100, 1)
            : ($cur > 0 ? 100 : 0);
        $deltas = [
            'users' => $delta(
                User::where('created_at', '>=', $last30)->count(),
                User::whereBetween('created_at', [$prev30, $last30])->count()),
            'jobs' => $delta(
                Job::where('created_at', '>=', $last30)->count(),
                Job::whereBetween('created_at', [$prev30, $last30])->count()),
            'applications' => $delta(
                JobApplication::where('applied_at', '>=', $last30)->count(),
                JobApplication::whereBetween('applied_at', [$prev30, $last30])->count()),
            'revenue' => $delta(
                Payment::where('status', 'paid')->where('paid_at', '>=', $last30)->sum('amount'),
                Payment::where('status', 'paid')->whereBetween('paid_at', [$prev30, $last30])->sum('amount')),
        ];

        $pending = [
            'jobs' => Job::where('status', 'pending')->count(),
            'companies' => Company::where('verification_status', 'pending')->count(),
            'tickets' => \App\Models\SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'reports' => \App\Models\JobReport::where('status', 'pending')->count()
                + \App\Models\UserReport::where('status', 'pending')->count(),
            'enquiries' => \App\Models\ContactEnquiry::where('status', 'new')->count(),
        ];

        $recentUsers = User::latest()->take(6)->get();
        $recentJobs = Job::with('company')->latest()->take(6)->get();
        $recentPayments = Payment::with('user')->where('status', 'paid')->latest('paid_at')->take(5)->get();

        // Last 30 days registration + application trend
        $registrations = User::where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd');
        $applicationsTrend = JobApplication::where('applied_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(applied_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd');
        $revenueTrend = Payment::where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(paid_at) d, SUM(amount) c')->groupBy('d')->pluck('c', 'd');

        return view('admin.dashboard', compact(
            'stats', 'deltas', 'pending', 'recentUsers', 'recentJobs', 'recentPayments',
            'registrations', 'applicationsTrend', 'revenueTrend'
        ));
    }

    public function chartData(Request $request)
    {
        $days = min((int) $request->query('days', 30), 365);
        $labels = collect(range($days - 1, 0))->map(fn ($i) => now()->subDays($i)->toDateString());

        $fetch = fn (string $table, string $col, string $valueCol = null, string $where = null) =>
            DB::table($table)
                ->where($col, '>=', now()->subDays($days))
                ->when($where, fn ($q) => $q->whereRaw($where))
                ->selectRaw("DATE({$col}) d, " . ($valueCol ? "SUM({$valueCol})" : 'COUNT(*)') . ' c')
                ->groupBy('d')->pluck('c', 'd');

        $series = [
            'users' => $fetch('users', 'created_at'),
            'jobs' => $fetch('jobs', 'created_at'),
            'applications' => $fetch('job_applications', 'applied_at'),
            'revenue' => $fetch('payments', 'paid_at', 'amount', "status = 'paid'"),
        ];

        $data = [];
        foreach ($series as $key => $map) {
            $data[$key] = $labels->map(fn ($d) => round((float) ($map[$d] ?? 0), 2))->values();
        }

        return response()->json(['success' => true, 'data' => ['labels' => $labels->map(fn ($d) => \Carbon\Carbon::parse($d)->format('M d')), 'series' => $data]]);
    }
}
