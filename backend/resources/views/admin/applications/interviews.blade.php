@extends('layouts.dashboard')
@section('title', 'Interviews')
@section('page_title', 'Interviews')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Interviews</li>
@endsection

@php
    $statusLabels = ['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    $typeLabels = ['phone' => 'Phone', 'video' => 'Video', 'in_person' => 'In Person'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Interviews</h4>
        <p class="text-muted mb-0">All scheduled interviews across applications. Read-only view.</p>
    </div>
</div>

{{-- Status filter --}}
<div class="btn-group btn-group-sm mb-3">
    <a href="{{ route('admin.interviews.index') }}" class="btn {{ !request('status') ? 'btn-primary' : 'btn-outline-primary' }}">All</a>
    @foreach($statusLabels as $s => $label)
    <a href="{{ route('admin.interviews.index', ['status' => $s]) }}" class="btn {{ request('status') === $s ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Candidate</th><th>Job</th><th>Company</th><th>Scheduled</th><th>Type</th><th>Interviewer</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($interviews as $iv)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $iv->application?->candidate?->name ?? '—' }}</div>
                            <div class="text-muted small">{{ $iv->application?->candidate?->email }}</div>
                        </td>
                        <td>{{ $iv->application?->job?->title ?? '—' }}</td>
                        <td>{{ $iv->application?->job?->company?->name ?? '—' }}</td>
                        <td>
                            {{ $iv->scheduled_at?->format('d M Y, h:i A') ?? '—' }}
                            @if($iv->timezone)<div class="text-muted small">{{ $iv->timezone }}</div>@endif
                            @if($iv->scheduled_at?->isPast() && $iv->status === 'scheduled')<span class="badge bg-warning-subtle text-warning">Past</span>@endif
                        </td>
                        <td>{{ $typeLabels[$iv->type] ?? ucfirst(str_replace('_', ' ', $iv->type ?? '—')) }}</td>
                        <td>{{ $iv->interviewer_name ?? '—' }}</td>
                        <td><span class="status-badge status-{{ $iv->status }}">{{ $statusLabels[$iv->status] ?? ucfirst($iv->status ?? '—') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-calendar-event display-4 d-block mb-2"></i>
                        No interviews found.
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($interviews->hasPages())
    <div class="card-footer">{{ $interviews->links() }}</div>
    @endif
</div>
@endsection
