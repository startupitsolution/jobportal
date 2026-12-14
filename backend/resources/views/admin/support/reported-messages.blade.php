@extends('layouts.dashboard')
@section('title', 'Reported Messages')
@section('page_title', 'Reported Messages')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.support.tickets') }}">Support</a></li>
<li class="breadcrumb-item active">Reported Messages</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Reported Messages</h4>
        <p class="text-muted mb-0">Messages flagged by users for moderation review</p>
    </div>
    <a href="{{ route('admin.reports.users') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-person-exclamation me-1"></i>Reported Users</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Reported Message</th>
                    <th>Sender</th>
                    <th>Reported By</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Reported</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $r)
                @php
                    $statusClass = ['pending' => 'badge-soft-warning', 'reviewed' => 'badge-soft-info', 'dismissed' => 'badge-soft-secondary', 'action_taken' => 'badge-soft-danger', 'resolved' => 'badge-soft-success'][$r->status] ?? 'badge-soft-secondary';
                    $message = $r->message;
                @endphp
                <tr>
                    <td style="max-width:340px">
                        <div class="fw-semibold small">{{ \Illuminate\Support\Str::limit($message?->body ?? '(message unavailable)', 120) }}</div>
                        @if($message?->conversation_id)
                        <div class="text-muted xsmall">Conversation #{{ $message->conversation_id }} · {{ $message->created_at?->diffForHumans() }}</div>
                        @endif
                    </td>
                    <td class="small">{{ $message?->sender?->name ?? 'User #' . ($message?->sender_id ?? '?') }}<br><span class="text-muted xsmall">{{ $message?->sender?->email }}</span></td>
                    <td class="small">{{ $r->reporter?->name ?? 'User #' . $r->reporter_id }}</td>
                    <td>
                        <span class="badge badge-soft-primary">{{ ucfirst(str_replace('_', ' ', $r->reason)) }}</span>
                        @if($r->details)<div class="text-muted xsmall mt-1">{{ \Illuminate\Support\Str::limit($r->details, 60) }}</div>@endif
                    </td>
                    <td><span class="badge {{ $statusClass }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span></td>
                    <td class="small text-muted text-nowrap">{{ $r->created_at->diffForHumans() }}</td>
                </tr>
                @empty
                <tr><td colspan="6">
                    <div class="empty-state">
                        <i class="bi bi-chat-square-text"></i>
                        <div>No reported messages.</div>
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $reports->links() }}</div>
@endsection
