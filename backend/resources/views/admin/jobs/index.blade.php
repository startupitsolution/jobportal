@extends('layouts.dashboard')
@section('title', 'Jobs')
@section('page_title', 'Jobs')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Jobs</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Jobs</h4>
        <p class="text-muted mb-0">Moderate, approve and manage all job postings</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.jobs.reports') }}" class="btn btn-outline-warning"><i class="bi bi-flag me-1"></i>Reports</a>
        <a href="{{ route('admin.jobs.create') }}" class="btn btn-primary"><i class="bi bi-plus me-1"></i>Post Job</a>
    </div>
</div>

{{-- Status summary --}}
<div class="row g-3 mb-4">
    @foreach(['pending' => ['bg-warning-subtle text-warning', 'Pending'], 'active' => ['bg-success-subtle text-success', 'Active'], 'paused' => ['bg-secondary-subtle text-secondary', 'Paused'], 'closed' => ['bg-danger-subtle text-danger', 'Closed'], 'rejected' => ['bg-danger-subtle text-danger', 'Rejected']] as $status => [$cls, $label])
    <div class="col-6 col-md">
        <a href="{{ route('admin.jobs.index', ['status' => $status]) }}" class="text-decoration-none">
            <div class="kpi-card {{ request('status') === $status ? 'border-primary' : '' }}">
                <div class="kpi-icon {{ $cls }}"><i class="bi bi-briefcase"></i></div>
                <div><div class="kpi-value">{{ $counts[$status] ?? 0 }}</div><div class="kpi-label">{{ $label }}</div></div>
            </div>
        </a>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body py-3">
    <form method="GET" action="{{ route('admin.jobs.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Title or company..." value="{{ request('q') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['draft','pending','active','paused','closed','expired','rejected'] as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Category</label>
            <select name="category" class="form-select">
                <option value="">All categories</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex flex-column gap-1">
            <label class="form-label small mb-1">Flags</label>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="featured" value="1" id="fFeatured" {{ request()->boolean('featured') ? 'checked' : '' }}>
                <label class="form-check-label small" for="fFeatured">Featured only</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remote" value="1" id="fRemote" {{ request()->boolean('remote') ? 'checked' : '' }}>
                <label class="form-check-label small" for="fRemote">Remote only</label>
            </div>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('admin.jobs.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>

{{-- Bulk actions + table --}}
<form method="POST" action="{{ route('admin.jobs.bulk') }}" id="bulkForm">
    @csrf
    <div class="card">
        <div class="card-header d-flex align-items-center gap-2">
            <select name="action" class="form-select form-select-sm" style="max-width:160px">
                <option value="">Bulk action...</option>
                <option value="approve">Approve selected</option>
                <option value="close">Close selected</option>
                <option value="delete">Delete selected</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Apply bulk action to selected jobs?')">Apply</button>
            <span class="text-muted small ms-auto" id="selCount">0 selected</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width:40px"><input type="checkbox" class="form-check-input" id="checkAll"></th>
                            <th>Job</th>
                            <th>Company</th>
                            <th>Category</th>
                            <th>Location</th>
                            <th>Type</th>
                            <th>Salary</th>
                            <th>Applicants</th>
                            <th>Status</th>
                            <th>Posted</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                        <tr>
                            <td><input type="checkbox" class="form-check-input job-check" name="ids[]" value="{{ $job->id }}"></td>
                            <td>
                                <a href="{{ route('admin.jobs.show', $job) }}" class="fw-semibold text-decoration-none">{{ $job->title }}</a>
                                @if($job->is_featured)<span class="badge badge-soft-accent ms-1"><i class="bi bi-star-fill"></i></span>@endif
                                @if($job->is_remote)<span class="badge badge-soft-info ms-1">Remote</span>@endif
                            </td>
                            <td>{{ $job->company?->name ?? '-' }}</td>
                            <td>{{ $job->category?->name ?? '-' }}</td>
                            <td>{{ $job->location_text ?: ($job->city?->name ?? '-') }}</td>
                            <td>{{ $job->jobType?->name ?? '-' }}</td>
                            <td class="small">{{ $job->formatted_salary ?? '-' }}</td>
                            <td><span class="fw-semibold">{{ $job->applications_count }}</span></td>
                            <td><span class="status-badge status-{{ $job->status }}">{{ ucfirst($job->status) }}</span></td>
                            <td class="text-muted small">{{ $job->created_at->format('M d, Y') }}</td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('admin.jobs.show', $job) }}"><i class="bi bi-eye me-2"></i>View</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.jobs.edit', $job) }}"><i class="bi bi-pencil me-2"></i>Edit</a></li>
                                        @if(in_array($job->status, ['pending','draft']))
                                        <li>
                                            <form method="POST" action="{{ route('admin.jobs.approve', $job) }}">
                                                @csrf
                                                <button class="dropdown-item text-success"><i class="bi bi-check-circle me-2"></i>Approve</button>
                                            </form>
                                        </li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.jobs.reject', $job) }}" onsubmit="var r=prompt('Rejection reason:'); if(!r){event.preventDefault();return false;} this.querySelector('[name=reason]').value=r;">
                                                @csrf
                                                <input type="hidden" name="reason" value="">
                                                <button class="dropdown-item text-danger"><i class="bi bi-x-circle me-2"></i>Reject</button>
                                            </form>
                                        </li>
                                        @endif
                                        <li>
                                            <form method="POST" action="{{ route('admin.jobs.feature', $job) }}">
                                                @csrf
                                                <button class="dropdown-item"><i class="bi bi-star me-2"></i>{{ $job->is_featured ? 'Unfeature' : 'Feature' }}</button>
                                            </form>
                                        </li>
                                        @if($job->status === 'active')
                                        <li>
                                            <form method="POST" action="{{ route('admin.jobs.close', $job) }}" onsubmit="return confirm('Close this job?')">
                                                @csrf
                                                <button class="dropdown-item text-warning"><i class="bi bi-lock me-2"></i>Close</button>
                                            </form>
                                        </li>
                                        @endif
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.jobs.destroy', $job) }}" onsubmit="return confirm('Delete this job? This cannot be undone.')">
                                                @csrf @method('DELETE')
                                                <button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="11" class="text-center text-muted py-5">
                            <i class="bi bi-briefcase d-block fs-2 mb-2"></i>
                            No jobs found.
                            @if(request()->hasAny(['q','status','category','featured','remote']))<a href="{{ route('admin.jobs.index') }}">Clear filters</a>@else<a href="{{ route('admin.jobs.create') }}">Post a job</a>@endif
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($jobs->hasPages())
        <div class="card-footer">{{ $jobs->links() }}</div>
        @endif
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const all = document.getElementById('checkAll');
    const boxes = document.querySelectorAll('.job-check');
    const count = document.getElementById('selCount');
    function update() { count.textContent = document.querySelectorAll('.job-check:checked').length + ' selected'; }
    if (all) all.addEventListener('change', function () { boxes.forEach(b => b.checked = all.checked); update(); });
    boxes.forEach(b => b.addEventListener('change', update));
})();
</script>
@endpush
