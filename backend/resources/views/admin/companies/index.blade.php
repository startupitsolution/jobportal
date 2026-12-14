@extends('layouts.dashboard')
@section('title', 'Companies')
@section('page_title', 'Companies')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Companies</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Companies</h4>
        <p class="text-muted mb-0">Manage registered companies and verification status</p>
    </div>
    <a href="{{ route('admin.companies.create') }}" class="btn btn-primary"><i class="bi bi-plus me-1"></i>Add Company</a>
</div>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body py-3">
    <form method="GET" action="{{ route('admin.companies.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Search company name..." value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['active','suspended'] as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Verification</label>
            <select name="verification" class="form-select">
                <option value="">All verifications</option>
                @foreach(['pending','verified','rejected','unverified'] as $v)
                <option value="{{ $v }}" {{ request('verification') === $v ? 'selected' : '' }}>{{ ucfirst($v) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('admin.companies.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>

{{-- Companies table --}}
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Industry</th>
                        <th>Location</th>
                        <th>Jobs</th>
                        <th>Verification</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($companies as $company)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar-initials" style="width:40px;height:40px;font-size:.9rem">
                                    @if($company->logo)<img src="{{ asset('storage/'.$company->logo) }}" class="rounded" style="width:40px;height:40px;object-fit:cover">@else{{ strtoupper(substr($company->name,0,1)) }}@endif
                                </div>
                                <div>
                                    <a href="{{ route('admin.companies.show', $company) }}" class="fw-semibold text-decoration-none">{{ $company->name }}</a>
                                    @if($company->is_featured)<span class="badge badge-soft-accent ms-1"><i class="bi bi-star-fill"></i></span>@endif
                                    <div class="text-muted small">{{ $company->owner?->user?->email ?? $company->email ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $company->industry?->name ?? '-' }}</td>
                        <td>{{ $company->headquarters ?? '-' }}</td>
                        <td><span class="fw-semibold">{{ $company->jobs_count }}</span><span class="text-muted"> / {{ $company->members_count }} members</span></td>
                        <td><span class="status-badge status-{{ $company->verification_status }}">{{ ucfirst($company->verification_status ?? 'none') }}</span></td>
                        <td><span class="status-badge status-{{ $company->status }}">{{ ucfirst($company->status) }}</span></td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="{{ route('admin.companies.show', $company) }}"><i class="bi bi-eye me-2"></i>View</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.companies.edit', $company) }}"><i class="bi bi-pencil me-2"></i>Edit</a></li>
                                    @if($company->verification_status !== 'verified')
                                    <li>
                                        <form method="POST" action="{{ route('admin.companies.verify', $company) }}">
                                            @csrf
                                            <button class="dropdown-item text-success"><i class="bi bi-patch-check me-2"></i>Verify</button>
                                        </form>
                                    </li>
                                    @endif
                                    <li>
                                        <form method="POST" action="{{ route('admin.companies.feature', $company) }}">
                                            @csrf
                                            <button class="dropdown-item"><i class="bi bi-star {{ $company->is_featured ? 'me-2' : 'me-2' }}"></i>{{ $company->is_featured ? 'Unfeature' : 'Feature' }}</button>
                                        </form>
                                    </li>
                                    @if($company->status === 'active')
                                    <li>
                                        <form method="POST" action="{{ route('admin.companies.status', $company) }}" onsubmit="return confirm('Suspend this company?')">
                                            @csrf
                                            <input type="hidden" name="status" value="suspended">
                                            <button class="dropdown-item text-warning"><i class="bi bi-pause-circle me-2"></i>Suspend</button>
                                        </form>
                                    </li>
                                    @else
                                    <li>
                                        <form method="POST" action="{{ route('admin.companies.status', $company) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="active">
                                            <button class="dropdown-item text-success"><i class="bi bi-play-circle me-2"></i>Activate</button>
                                        </form>
                                    </li>
                                    @endif
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="POST" action="{{ route('admin.companies.destroy', $company) }}" onsubmit="return confirm('Delete this company? This cannot be undone.')">
                                            @csrf @method('DELETE')
                                            <button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-building d-block fs-2 mb-2"></i>
                        No companies found.
                        @if(request()->hasAny(['q','status','verification']))<a href="{{ route('admin.companies.index') }}">Clear filters</a>@else<a href="{{ route('admin.companies.create') }}">Add your first company</a>@endif
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($companies->hasPages())
    <div class="card-footer">{{ $companies->links() }}</div>
    @endif
</div>
@endsection
