@extends('layouts.dashboard')
@section('title', 'Job Alerts')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Job Alerts')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Job Alerts</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@php
    $freqMeta = [
        'instant' => ['bi-lightning-charge', 'Instant'],
        'daily' => ['bi-clock', 'Daily digest'],
        'weekly' => ['bi-calendar-week', 'Weekly digest'],
    ];
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Job Alerts</h4>
        <p class="text-muted mb-0">Get notified when new jobs match your criteria.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAlertModal"><i class="bi bi-plus-lg me-1"></i>New Alert</button>
</div>

{{-- Create alert modal --}}
<div class="modal fade" id="createAlertModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('candidate.job-alerts.store') }}">
                @csrf
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-bell me-2 text-primary"></i>Create Job Alert</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Alert Name <span class="text-danger">*</span></label>
                        <input name="name" class="form-control" placeholder="e.g. Laravel Developer roles" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keywords</label>
                        <input name="keywords" class="form-control" placeholder="e.g. laravel, php, remote" maxlength="255">
                        <div class="form-text">Comma-separated keywords to match jobs.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Location</label>
                            <input name="location" class="form-control" placeholder="e.g. Mumbai" maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Min. Salary (Rs.)</label>
                            <input type="number" name="min_salary" class="form-control" min="0" placeholder="Optional">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Frequency <span class="text-danger">*</span></label>
                        <select name="frequency" class="form-select" required>
                            <option value="daily">Daily digest</option>
                            <option value="weekly">Weekly digest</option>
                            <option value="instant">Instant alerts</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary"><i class="bi bi-bell me-1"></i>Create Alert</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-bell me-2 text-primary"></i>Your Alerts</h6></div>
            <div class="card-body">
                @forelse($alerts as $alert)
                @php $fm = $freqMeta[$alert->frequency] ?? ['bi-bell', ucfirst($alert->frequency)]; @endphp
                <div class="list-item">
                    <div class="d-flex align-items-start gap-3">
                        <div class="gradient-icon flex-shrink-0" style="width:42px;height:42px"><i class="bi bi-bell"></i></div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-semibold">{{ $alert->name }}</span>
                                @if($alert->is_active)<span class="badge badge-soft-success"><i class="bi bi-check-circle me-1"></i>Active</span>
                                @else<span class="badge badge-soft-secondary"><i class="bi bi-pause-circle me-1"></i>Paused</span>@endif
                            </div>
                            <div class="text-muted small mt-1">
                                <i class="bi {{ $fm[0] }} me-1"></i>{{ $fm[1] }}
                                @if($alert->last_sent_at)· last sent {{ $alert->last_sent_at->diffForHumans() }}@endif
                            </div>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <form method="POST" action="{{ route('candidate.job-alerts.toggle', $alert) }}">@csrf
                                <button class="btn btn-sm {{ $alert->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $alert->is_active ? 'Pause alert' : 'Resume alert' }}">
                                    <i class="bi {{ $alert->is_active ? 'bi-pause-fill' : 'bi-play-fill' }}"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('candidate.job-alerts.destroy', $alert) }}" onsubmit="return confirm('Delete this alert?')">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <i class="bi bi-bell-slash"></i>
                    <h5>No alerts yet</h5>
                    <p>Create an alert and we'll notify you when matching jobs are posted.</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAlertModal">Create Your First Alert</button>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h6 class="card-title mb-3"><i class="bi bi-lightbulb me-2 text-primary"></i>Tips</h6>
            <ul class="list-unstyled small mb-0">
                <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Use specific keywords for better matches.</li>
                <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Instant alerts work best for hot roles.</li>
                <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Daily digests keep your inbox clean.</li>
                <li class="d-flex gap-2"><i class="bi bi-check-circle-fill text-success mt-1"></i>Pause alerts anytime without losing them.</li>
            </ul>
        </div></div>
    </div>
</div>
@endsection
