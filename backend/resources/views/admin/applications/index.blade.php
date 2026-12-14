@extends('layouts.dashboard')
@section('title', 'Applications')
@section('page_title', 'Applications')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Applications</li>
@endsection

@php
    $statusLabels = [
        'applied' => 'Applied', 'in_review' => 'In Review', 'shortlisted' => 'Shortlisted',
        'interview_scheduled' => 'Interview', 'interviewed' => 'Interviewed', 'offered' => 'Offered',
        'hired' => 'Hired', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn',
    ];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Job Applications</h4>
        <p class="text-muted mb-0">Review and track all candidate applications across jobs.</p>
    </div>
</div>

{{-- Status chips --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.applications.index') }}"
       class="badge {{ !request('status') ? 'bg-primary' : 'bg-secondary-subtle text-secondary border' }} text-decoration-none">
        All <span class="ms-1">{{ $counts->sum() }}</span>
    </a>
    @foreach($statusLabels as $s => $label)
        @if(($counts[$s] ?? 0) > 0 || request('status') === $s)
        <a href="{{ route('admin.applications.index', ['status' => $s]) }}"
           class="badge {{ request('status') === $s ? 'bg-primary' : 'bg-light text-dark border' }} text-decoration-none">
            {{ $label }} <span class="ms-1">{{ $counts[$s] ?? 0 }}</span>
        </a>
        @endif
    @endforeach
</div>

{{-- Search --}}
<form method="GET" action="{{ route('admin.applications.index') }}" class="card mb-4">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Candidate name, email or job title">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach($statusLabels as $s => $label)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="{{ route('admin.applications.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Candidate</th><th>Job</th><th>Company</th><th>Status</th><th>Applied</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($applications as $app)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($app->candidate?->avatar)
                                    <img src="{{ asset('storage/'.$app->candidate->avatar) }}" class="avatar-sm rounded-circle" alt="">
                                @else
                                    <span class="avatar-initials avatar-sm rounded-circle">{{ strtoupper(substr($app->candidate?->name ?? '?', 0, 1)) }}</span>
                                @endif
                                <div>
                                    <div class="fw-semibold">{{ $app->candidate?->name ?? 'Unknown' }}</div>
                                    <div class="text-muted small">{{ $app->candidate?->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $app->job?->title ?? '—' }}</div>
                            @if($app->resume)<div class="text-muted small"><i class="bi bi-file-earmark-person me-1"></i>{{ $app->resume->title }}</div>@endif
                        </td>
                        <td>{{ $app->job?->company?->name ?? '—' }}</td>
                        <td><span class="status-badge status-{{ $app->status }}">{{ $statusLabels[$app->status] ?? str_replace('_', ' ', $app->status) }}</span></td>
                        <td>{{ $app->applied_at?->format('d M Y') ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.applications.show', $app) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">
                        <i class="bi bi-file-earmark-person display-4 d-block mb-2"></i>
                        No applications found.
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($applications->hasPages())
    <div class="card-footer">{{ $applications->links() }}</div>
    @endif
</div>
@endsection
