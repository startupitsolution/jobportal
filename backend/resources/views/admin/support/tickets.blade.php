@extends('layouts.dashboard')
@section('title', 'Support Tickets')
@section('page_title', 'Support Tickets')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Support Tickets</li>
@endsection

@section('content')
@php
    $statuses = ['open' => 'Open', 'in_progress' => 'In Progress', 'awaiting_reply' => 'Awaiting Reply', 'resolved' => 'Resolved', 'closed' => 'Closed'];
    $priorities = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'];
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Support Tickets</h4>
        <p class="text-muted mb-0">Customer support requests and conversations</p>
    </div>
</div>

{{-- Status counts --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md">
        <a href="{{ route('admin.support.tickets') }}" class="text-decoration-none">
            <div class="kpi-card {{ request('status') ? '' : 'border-primary' }}">
                <div class="kpi-value">{{ array_sum($counts->all()) }}</div>
                <div class="kpi-label">All Tickets</div>
            </div>
        </a>
    </div>
    @foreach($statuses as $key => $label)
    <div class="col-6 col-md">
        <a href="{{ route('admin.support.tickets', ['status' => $key]) }}" class="text-decoration-none">
            <div class="kpi-card {{ request('status') === $key ? 'border-primary' : '' }}">
                <div class="kpi-value">{{ $counts[$key] ?? 0 }}</div>
                <div class="kpi-label">{{ $label }}</div>
            </div>
        </a>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Priority</label>
                <select name="priority" class="form-select form-select-sm">
                    <option value="">All priorities</option>
                    @foreach($priorities as $key => $label)
                    <option value="{{ $key }}" {{ request('priority') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('admin.support.tickets') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Ticket</th>
                    <th>User</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th style="width:60px"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $t)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $t->subject }}</div>
                        <div class="text-muted xsmall">{{ $t->ticket_number }}</div>
                    </td>
                    <td>
                        <div>{{ $t->user?->name ?? '—' }}</div>
                        <div class="text-muted xsmall">{{ $t->user?->email }}</div>
                    </td>
                    <td class="small">{{ $t->category?->name ?? '—' }}</td>
                    <td>
                        @php $pClass = ['low' => 'badge-soft-info', 'medium' => 'badge-soft-warning', 'high' => 'badge-soft-danger', 'urgent' => 'badge-soft-danger'][$t->priority] ?? 'badge-soft-secondary'; @endphp
                        <span class="badge {{ $pClass }}">{{ ucfirst($t->priority) }}</span>
                    </td>
                    <td><span class="status-badge status-{{ str_replace(' ', '_', $t->status) }} badge {{ $t->status === 'resolved' || $t->status === 'closed' ? 'badge-soft-success' : ($t->status === 'open' ? 'badge-soft-danger' : 'badge-soft-warning') }}">{{ str_replace('_', ' ', ucfirst($t->status)) }}</span></td>
                    <td class="small text-muted text-nowrap">{{ $t->updated_at->diffForHumans() }}</td>
                    <td><a href="{{ route('admin.support.tickets.show', $t) }}" class="icon-btn" title="View"><i class="bi bi-arrow-right"></i></a></td>
                </tr>
                @empty
                <tr><td colspan="7">
                    <div class="empty-state">
                        <i class="bi bi-headset"></i>
                        <div>No tickets found{{ request()->anyFilled(['status','priority']) ? ' for the selected filters' : '' }}.</div>
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
