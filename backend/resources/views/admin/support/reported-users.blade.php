@extends('layouts.dashboard')
@section('title', 'Reported Users')
@section('page_title', 'Reported Users')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.support.tickets') }}">Support</a></li>
<li class="breadcrumb-item active">Reported Users</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Reported Users</h4>
        <p class="text-muted mb-0">User-submitted reports requiring moderation</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.reports.messages') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-chat-square-text me-1"></i>Reported Messages</a>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Reported User</th>
                    <th>Reported By</th>
                    <th>Reason</th>
                    <th>Details</th>
                    <th>Status</th>
                    <th>Reported</th>
                    <th style="width:220px">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $r)
                @php
                    $statusClass = ['pending' => 'badge-soft-warning', 'reviewed' => 'badge-soft-info', 'dismissed' => 'badge-soft-secondary', 'action_taken' => 'badge-soft-danger', 'resolved' => 'badge-soft-success'][$r->status] ?? 'badge-soft-secondary';
                @endphp
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $r->reportedUser?->name ?? 'User #' . $r->reported_user_id }}</div>
                        <div class="text-muted xsmall">{{ $r->reportedUser?->email }}</div>
                    </td>
                    <td class="small">{{ $r->reporter?->name ?? 'User #' . $r->reporter_id }}</td>
                    <td><span class="badge badge-soft-primary">{{ ucfirst(str_replace('_', ' ', $r->reason)) }}</span></td>
                    <td class="small text-muted" style="max-width:260px">{{ \Illuminate\Support\Str::limit($r->details, 90) }}</td>
                    <td><span class="badge {{ $statusClass }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span></td>
                    <td class="small text-muted text-nowrap">{{ $r->created_at->diffForHumans() }}</td>
                    <td>
                        @if(!in_array($r->status, ['resolved', 'dismissed', 'action_taken', 'reviewed']))
                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#resolve-{{ $r->id }}">Resolve</button>
                        @else
                        <span class="text-muted xsmall">{{ $r->reviewed_by ? 'Handled' : '—' }}</span>
                        @endif
                    </td>
                </tr>
                @if(!in_array($r->status, ['resolved', 'dismissed', 'action_taken', 'reviewed']))
                <tr class="collapse" id="resolve-{{ $r->id }}">
                    <td colspan="7" class="bg-light">
                        <form method="POST" action="{{ route('admin.reports.users.resolve', $r) }}" class="row g-2 p-2 align-items-end" onsubmit="return confirm('Resolve this report with the selected action? Suspending will disable the user account.')">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Action</label>
                                <select name="action" class="form-select form-select-sm" required>
                                    <option value="dismiss">Dismiss — no action</option>
                                    <option value="warn">Warn user</option>
                                    <option value="suspend">Suspend user</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Resolution note (optional)</label>
                                <input type="text" name="note" class="form-control form-control-sm" maxlength="500" placeholder="Internal note…">
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary btn-sm"><i class="bi bi-check2 me-1"></i>Resolve Report</button>
                            </div>
                        </form>
                    </td>
                </tr>
                @endif
                @empty
                <tr><td colspan="7">
                    <div class="empty-state">
                        <i class="bi bi-shield-check"></i>
                        <div>No user reports{{ request('status') ? ' with this status' : '' }}.</div>
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $reports->links() }}</div>
@endsection
