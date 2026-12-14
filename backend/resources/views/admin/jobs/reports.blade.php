@extends('layouts.dashboard')
@section('title', 'Job Reports')
@section('page_title', 'Job Reports')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.jobs.index') }}">Jobs</a></li>
    <li class="breadcrumb-item active">Reports</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Job Reports</h4>
        <p class="text-muted mb-0">Review reports submitted by users and resolve them</p>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Company</th>
                        <th>Reporter</th>
                        <th>Reason</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Reported</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $report)
                    <tr>
                        <td>
                            @if($report->job)
                            <a href="{{ route('admin.jobs.show', $report->job) }}" class="fw-semibold text-decoration-none">{{ $report->job->title }}</a>
                            @else<span class="text-muted">Job #{{ $report->job_id }}</span>@endif
                        </td>
                        <td>{{ $report->job?->company?->name ?? '-' }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-initials" style="width:32px;height:32px;font-size:.75rem">{{ strtoupper(substr($report->user?->name ?? 'U',0,1)) }}</span>
                                <span class="small fw-semibold">{{ $report->user?->name ?? 'Unknown' }}</span>
                            </div>
                        </td>
                        <td><span class="badge badge-soft-warning">{{ ucfirst(str_replace('_', ' ', $report->reason)) }}</span></td>
                        <td class="small text-muted" style="max-width:240px">{{ \Illuminate\Support\Str::limit($report->details, 100) }}</td>
                        <td><span class="badge {{ $report->status === 'resolved' ? 'bg-success' : ($report->status === 'dismissed' ? 'bg-secondary' : 'bg-warning text-dark') }}">{{ ucfirst($report->status) }}</span></td>
                        <td class="text-muted small">{{ $report->created_at->format('M d, Y') }}</td>
                        <td class="text-end">
                            @if(!in_array($report->status, ['resolved','dismissed']))
                            <div class="d-inline-flex gap-1">
                                <form method="POST" action="{{ route('admin.jobs.reports.resolve', $report) }}" onsubmit="return confirm('Mark this report as resolved?')">
                                    @csrf
                                    <input type="hidden" name="status" value="resolved">
                                    <button class="btn btn-sm btn-outline-success" title="Resolve"><i class="bi bi-check-lg"></i></button>
                                </form>
                                <form method="POST" action="{{ route('admin.jobs.reports.resolve', $report) }}" onsubmit="return confirm('Dismiss this report?')">
                                    @csrf
                                    <input type="hidden" name="status" value="dismissed">
                                    <button class="btn btn-sm btn-outline-secondary" title="Dismiss"><i class="bi bi-x-lg"></i></button>
                                </form>
                            </div>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">
                        <i class="bi bi-flag d-block fs-2 mb-2"></i>
                        No job reports.
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($reports->hasPages())
    <div class="card-footer">{{ $reports->links() }}</div>
    @endif
</div>
@endsection
