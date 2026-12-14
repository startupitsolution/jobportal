@extends('layouts.dashboard')
@section('title', 'Ticket ' . $ticket->ticket_number)
@section('page_title', 'Support Ticket')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.support.tickets') }}">Support Tickets</a></li>
<li class="breadcrumb-item active">{{ $ticket->ticket_number }}</li>
@endsection

@section('content')
@php
    $statusBadge = ['open' => 'badge-soft-danger', 'in_progress' => 'badge-soft-warning', 'awaiting_reply' => 'badge-soft-info', 'resolved' => 'badge-soft-success', 'closed' => 'badge-soft-secondary'][$ticket->status] ?? 'badge-soft-secondary';
    $priorityBadge = ['low' => 'badge-soft-info', 'medium' => 'badge-soft-warning', 'high' => 'badge-soft-danger', 'urgent' => 'badge-soft-danger'][$ticket->priority] ?? 'badge-soft-secondary';
@endphp

<a href="{{ route('admin.support.tickets') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Back to tickets</a>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">{{ $ticket->subject }}</h6>
                <span class="badge {{ $statusBadge }}">{{ str_replace('_', ' ', ucfirst($ticket->status)) }}</span>
            </div>
            <div class="card-body">
                {{-- Message thread --}}
                <div class="d-flex flex-column gap-3">
                    @forelse($ticket->messages->sortBy('created_at') as $msg)
                    @php $isStaff = (bool) ($msg->is_internal ?? false) || ($msg->user_id === auth()->id()); @endphp
                    <div class="d-flex gap-3 {{ $isStaff ? 'flex-row-reverse' : '' }}">
                        <div class="avatar-initials {{ $isStaff ? 'bg-primary text-white' : 'bg-secondary-subtle' }}" style="width:38px;height:38px;flex-shrink:0">
                            {{ strtoupper(substr($msg->user?->name ?? 'S', 0, 1)) }}
                        </div>
                        <div class="{{ $isStaff ? 'text-end' : '' }}" style="max-width:75%">
                            <div class="small {{ $isStaff ? 'text-primary' : 'text-muted' }} fw-semibold">
                                {{ $msg->user?->name ?? 'Staff' }}
                                @if($isStaff)<span class="badge badge-soft-primary ms-1">Staff</span>@endif
                                <span class="fw-normal">· {{ $msg->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="border rounded p-3 mt-1 {{ $isStaff ? 'bg-primary-subtle' : 'bg-light' }} text-start" style="white-space:pre-wrap">{{ $msg->message }}</div>
                            @if($msg->attachment)
                            <a href="{{ asset('storage/' . $msg->attachment) }}" target="_blank" class="small"><i class="bi bi-paperclip me-1"></i>Attachment</a>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="empty-state"><i class="bi bi-chat-left-text"></i><div>No messages yet.</div></div>
                    @endforelse
                </div>

                @if(!in_array($ticket->status, ['closed']))
                <hr>
                <form method="POST" action="{{ route('admin.support.tickets.reply', $ticket) }}">
                    @csrf
                    <div class="mb-2">
                        <textarea name="message" class="form-control" rows="3" maxlength="5000" required placeholder="Type your reply…">{{ old('message') }}</textarea>
                    </div>
                    <button class="btn btn-primary btn-sm"><i class="bi bi-reply me-1"></i>Send Reply</button>
                    <span class="text-muted small ms-2">Replying sets the ticket to In Progress.</span>
                </form>
                @else
                <div class="alert alert-secondary small mt-3 mb-0"><i class="bi bi-lock me-1"></i>This ticket is closed. Reopen it to reply.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Details --}}
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">Details</h6></div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Ticket #</dt><dd class="col-7">{{ $ticket->ticket_number }}</dd>
                    <dt class="col-5 text-muted">User</dt><dd class="col-7">{{ $ticket->user?->name ?? '—' }}<br><span class="text-muted xsmall">{{ $ticket->user?->email }}</span></dd>
                    <dt class="col-5 text-muted">Category</dt><dd class="col-7">{{ $ticket->category?->name ?? '—' }}</dd>
                    <dt class="col-5 text-muted">Priority</dt><dd class="col-7"><span class="badge {{ $priorityBadge }}">{{ ucfirst($ticket->priority) }}</span></dd>
                    <dt class="col-5 text-muted">Status</dt><dd class="col-7"><span class="badge {{ $statusBadge }}">{{ str_replace('_', ' ', ucfirst($ticket->status)) }}</span></dd>
                    <dt class="col-5 text-muted">Assigned To</dt><dd class="col-7">{{ $ticket->assignedTo?->name ?? 'Unassigned' }}</dd>
                    <dt class="col-5 text-muted">Created</dt><dd class="col-7">{{ $ticket->created_at->format('M d, Y H:i') }}</dd>
                    <dt class="col-5 text-muted">Updated</dt><dd class="col-7">{{ $ticket->updated_at->diffForHumans() }}</dd>
                    @if($ticket->resolved_at)<dt class="col-5 text-muted">Resolved</dt><dd class="col-7">{{ $ticket->resolved_at->format('M d, Y H:i') }}</dd>@endif
                </dl>
            </div>
        </div>

        {{-- Status update --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Update Status</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.support.tickets.status', $ticket) }}">
                    @csrf
                    <div class="mb-3">
                        <select name="status" class="form-select">
                            @foreach(['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $val => $label)
                            <option value="{{ $val }}" {{ $ticket->status === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-check2 me-1"></i>Update Status</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
