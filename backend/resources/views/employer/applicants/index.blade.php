@extends('layouts.dashboard')
@section('title', 'Applicants')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Applicants')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Applicants</li>
@endsection

@php
    $statuses = ['applied','in_review','shortlisted','interview_scheduled','assessment','offered','hired','rejected','withdrawn'];
    $statusIcons = ['applied' => 'bi-inbox', 'in_review' => 'bi-search', 'shortlisted' => 'bi-star', 'interview_scheduled' => 'bi-calendar-event', 'assessment' => 'bi-clipboard-check', 'offered' => 'bi-send', 'hired' => 'bi-person-check', 'rejected' => 'bi-x-circle', 'withdrawn' => 'bi-box-arrow-left'];
    $quickAdvance = ['applied' => 'in_review', 'in_review' => 'shortlisted', 'shortlisted' => 'interview_scheduled'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Applicants</h4>
        <p class="text-muted mb-0">Manage candidates who applied to your jobs.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employer.interviews.index') }}" class="btn btn-outline-primary"><i class="bi bi-calendar-event me-1"></i>Interviews</a>
        <a href="{{ route('employer.applicants.board') }}" class="btn btn-primary"><i class="bi bi-kanban me-1"></i>Pipeline Board</a>
    </div>
</div>

{{-- Status tabs --}}
<ul class="nav nav-pills flex-nowrap gap-2 mb-3 overflow-auto pb-1" style="scrollbar-width:thin">
    <li class="nav-item">
        <a class="nav-link {{ !request('status') ? 'active' : '' }}" href="{{ route('employer.applicants.index', request()->except('status')) }}">
            All <span class="badge bg-light text-dark ms-1">{{ $counts->sum() }}</span>
        </a>
    </li>
    @foreach($statuses as $s)
    <li class="nav-item">
        <a class="nav-link {{ request('status') === $s ? 'active' : '' }}" href="{{ route('employer.applicants.index', array_merge(request()->except('status'), ['status' => $s])) }}">
            <i class="bi {{ $statusIcons[$s] }} me-1"></i>{{ str_replace('_',' ',$s) }}
            <span class="badge bg-light text-dark ms-1">{{ $counts[$s] ?? 0 }}</span>
        </a>
    </li>
    @endforeach
</ul>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body py-3">
    <form method="GET" action="{{ route('employer.applicants.index') }}" class="row g-2 align-items-end">
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <div class="col-md-4">
            <label class="form-label small mb-1">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Name or email..." value="{{ request('q') }}">
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Job</label>
            <select name="job_id" class="form-select">
                <option value="">All jobs</option>
                @foreach($jobs as $job)
                    <option value="{{ $job->id }}" {{ request('job_id') == $job->id ? 'selected' : '' }}>{{ $job->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach($statuses as $s)
                    <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ str_replace('_',' ',$s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('employer.applicants.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div></div>

{{-- Bulk action bar + table --}}
<form method="POST" action="{{ route('employer.applicants.bulk-status') }}" id="bulkForm">
    @csrf
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="mb-0">Applications <span class="text-muted fw-normal">({{ $applications->total() }})</span></h6>
            <div class="d-flex gap-2 align-items-center">
                <select name="status" class="form-select form-select-sm" style="width:auto" required>
                    <option value="">Set status...</option>
                    @foreach($statuses as $s)<option value="{{ $s }}">{{ str_replace('_',' ',$s) }}</option>@endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary" onclick="return confirm('Update status for selected applications?')">Apply</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:40px"><input type="checkbox" class="form-check-input" id="checkAll"></th>
                        <th>Candidate</th>
                        <th>Job</th>
                        <th>Applied</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="{{ $app->id }}" class="form-check-input row-check"></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($app->candidate?->avatar)
                                    <img src="{{ asset('storage/'.$app->candidate->avatar) }}" class="rounded-circle" width="36" height="36" style="object-fit:cover" alt="">
                                @else
                                    <div class="candidate-avatar sm">{{ strtoupper(substr($app->candidate?->name ?? 'C',0,1)) }}</div>
                                @endif
                                <div class="min-w-0">
                                    <div class="fw-semibold text-truncate">{{ $app->candidate?->name ?? 'Candidate' }}</div>
                                    <div class="text-muted small text-truncate">{{ $app->candidate?->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="small">{{ $app->job?->title }}</td>
                        <td class="text-muted small">{{ $app->applied_at?->format('d M Y') }}</td>
                        <td><span class="status-badge status-{{ $app->status }}"><i class="bi {{ $statusIcons[$app->status] ?? 'bi-tag' }}"></i> {{ str_replace('_',' ',$app->status) }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('employer.applicants.show', $app) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('employer.applicants.resume', $app) }}" class="btn btn-sm btn-outline-secondary" title="Resume"><i class="bi bi-file-earmark-text"></i></a>
                                @if(isset($quickAdvance[$app->status]))
                                <form method="POST" action="{{ route('employer.applicants.status', $app) }}" class="d-inline" title="Advance to {{ str_replace('_',' ',$quickAdvance[$app->status]) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $quickAdvance[$app->status] }}">
                                    <button class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-right-circle"></i></button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6">
                        <div class="empty-state py-5">
                            <i class="bi bi-inbox"></i>
                            <h6 class="fw-700">No applications found</h6>
                            <p class="small mb-3">{{ request('q') || request('status') || request('job_id') ? 'Try adjusting your filters.' : 'Applications will appear here once candidates apply to your jobs.' }}</p>
                            @if(request('q') || request('status') || request('job_id'))
                            <a href="{{ route('employer.applicants.index') }}" class="btn btn-outline-primary btn-sm">Clear filters</a>
                            @else
                            <a href="{{ route('employer.jobs.index') }}" class="btn btn-outline-primary btn-sm">Manage Jobs</a>
                            @endif
                        </div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($applications->hasPages())
        <div class="card-footer">{{ $applications->links() }}</div>
        @endif
    </div>
</form>
@endsection

@push('scripts')
<script>
document.getElementById('checkAll')?.addEventListener('change', function () {
    document.querySelectorAll('.row-check').forEach(c => c.checked = this.checked);
});
document.getElementById('bulkForm')?.addEventListener('submit', function (e) {
    if (!document.querySelector('.row-check:checked')) {
        e.preventDefault();
        alert('Please select at least one application.');
    }
});
</script>
@endpush
