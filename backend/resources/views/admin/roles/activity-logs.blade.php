@extends('layouts.dashboard')
@section('title', 'Activity Logs')
@section('page_title', 'Activity Logs')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.audit-logs.index') }}">Audit Logs</a></li>
<li class="breadcrumb-item active">Activity Logs</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1">Activity Logs</h4>
        <p class="text-muted mb-0">User activity events across the platform</p>
    </div>
    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-clipboard-data me-1"></i>Audit Logs</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>User</th><th>Type</th><th>Description</th><th>IP Address</th><th>Time</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td>
                        <div class="fw-semibold small">{{ $log->user?->name ?? 'System' }}</div>
                        <div class="text-muted xsmall">{{ $log->user?->email }}</div>
                    </td>
                    <td><span class="badge badge-soft-info">{{ $log->type }}</span></td>
                    <td class="small" style="max-width:380px">
                        {{ $log->description }}
                        @if($log->metadata)
                        <div class="text-muted xsmall text-truncate" title="{{ is_string($log->metadata) ? $log->metadata : json_encode($log->metadata) }}">{{ is_string($log->metadata) ? \Illuminate\Support\Str::limit($log->metadata, 60) : '' }}</div>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $log->ip_address ?? '—' }}</td>
                    <td class="small text-muted text-nowrap">{{ $log->created_at->format('M d, Y H:i') }}<br><span class="xsmall">{{ $log->created_at->diffForHumans() }}</span></td>
                </tr>
                @empty
                <tr><td colspan="5">
                    <div class="empty-state">
                        <i class="bi bi-activity"></i>
                        <div>No activity logged yet.</div>
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $logs->links() }}</div>
@endsection
