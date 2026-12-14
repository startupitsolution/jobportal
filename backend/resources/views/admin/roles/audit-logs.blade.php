@extends('layouts.dashboard')
@section('title', 'Audit Logs')
@section('page_title', 'Audit Logs')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.audit-logs.index') }}">Audit Logs</a></li>
<li class="breadcrumb-item active">Audit Logs</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1">Audit Logs</h4>
        <p class="text-muted mb-0">Record of administrative and sensitive actions</p>
    </div>
    <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-activity me-1"></i>Activity Logs</a>
</div>

<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Search action</label>
                <input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="e.g. user.updated">
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>User</th><th>Action</th><th>Subject</th><th>IP Address</th><th>Time</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td>
                        <div class="fw-semibold small">{{ $log->user?->name ?? 'System' }}</div>
                        <div class="text-muted xsmall">{{ $log->user?->email }}</div>
                    </td>
                    <td><span class="badge badge-soft-primary">{{ $log->action }}</span></td>
                    <td class="small text-muted">
                        @if($log->auditable_type)
                            {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="small text-muted">{{ $log->ip_address ?? '—' }}</td>
                    <td class="small text-muted text-nowrap">{{ $log->created_at->format('M d, Y H:i') }}<br><span class="xsmall">{{ $log->created_at->diffForHumans() }}</span></td>
                </tr>
                @empty
                <tr><td colspan="5">
                    <div class="empty-state">
                        <i class="bi bi-clock-history"></i>
                        <div>No audit logs{{ request('q') ? ' matching your search' : '' }}.</div>
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $logs->links() }}</div>
@endsection
