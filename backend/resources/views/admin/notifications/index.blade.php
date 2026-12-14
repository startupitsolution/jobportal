@extends('layouts.dashboard')
@section('title', 'Notifications')
@section('page_title', 'Notifications')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Notifications</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Sent Notifications</h4>
        <p class="text-muted mb-0">Log of all notifications delivered to users</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.notification-templates.index') }}" class="btn btn-outline-primary"><i class="bi bi-file-earmark-code me-1"></i>Templates</a>
        <a href="{{ route('admin.notifications.create') }}" class="btn btn-primary"><i class="bi bi-megaphone me-1"></i>New Broadcast</a>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:110px">Key / Type</th>
                    <th>Notification</th>
                    <th>Recipient</th>
                    <th>Status</th>
                    <th>Sent At</th>
                </tr>
            </thead>
            <tbody>
                @forelse($notifications as $n)
                @php
                    $data = json_decode($n->data ?? '{}', true) ?: [];
                    $title = $data['title'] ?? 'Notification';
                    $message = $data['message'] ?? '';
                @endphp
                <tr>
                    <td><span class="badge badge-soft-secondary">{{ $data['key'] ?? class_basename($n->type ?? 'notification') }}</span></td>
                    <td>
                        <div class="fw-semibold">{{ $title }}</div>
                        <div class="text-muted small text-truncate" style="max-width:420px">{{ \Illuminate\Support\Str::limit($message, 110) }}</div>
                        @if(!empty($data['action_url']))
                            <a href="{{ $data['action_url'] }}" class="small">{{ $data['action_url'] }}</a>
                        @endif
                    </td>
                    <td class="small text-muted">
                        #{{ $n->notifiable_id }}<br>
                        <span class="xsmall">{{ class_basename($n->notifiable_type ?? '') }}</span>
                    </td>
                    <td>
                        @if(!empty($n->read_at))
                            <span class="badge badge-soft-success">Read</span>
                        @else
                            <span class="badge badge-soft-warning">Unread</span>
                        @endif
                    </td>
                    <td class="small text-muted text-nowrap">{{ \Carbon\Carbon::parse($n->created_at)->format('M d, Y H:i') }}<br><span class="xsmall">{{ \Carbon\Carbon::parse($n->created_at)->diffForHumans() }}</span></td>
                </tr>
                @empty
                <tr><td colspan="5">
                    <div class="empty-state">
                        <i class="bi bi-bell-slash"></i>
                        <div>No notifications sent yet.</div>
                        <a href="{{ route('admin.notifications.create') }}" class="btn btn-primary btn-sm mt-3">Send a Broadcast</a>
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
