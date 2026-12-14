@extends('layouts.dashboard')
@section('title', $user->name)
@section('page_title', 'Employer Details')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.employers.index') }}">Employers</a></li>
    <li class="breadcrumb-item active">{{ $user->name }}</li>
@endsection

@php
    $company = $user->employerProfile?->company;
    $jobs = $company?->jobs ?? collect();
    $totalApplicants = $jobs->sum('applications_count');
    $activeJobs = $jobs->where('status', 'active')->count();
    $verification = $company?->verification;
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">{{ $user->name }}</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit User</a>
        <a href="{{ route('admin.employers.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

{{-- KPIs --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="kpi-card">
        <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-briefcase"></i></div>
        <div><div class="kpi-value">{{ $jobs->count() }}</div><div class="kpi-label">Jobs Posted</div></div>
    </div></div>
    <div class="col-6 col-md-3"><div class="kpi-card">
        <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-check-circle"></i></div>
        <div><div class="kpi-value">{{ $activeJobs }}</div><div class="kpi-label">Active Jobs</div></div>
    </div></div>
    <div class="col-6 col-md-3"><div class="kpi-card">
        <div class="kpi-icon bg-warning-subtle text-warning"><i class="bi bi-people"></i></div>
        <div><div class="kpi-value">{{ $totalApplicants }}</div><div class="kpi-label">Total Applicants</div></div>
    </div></div>
    <div class="col-6 col-md-3"><div class="kpi-card">
        <div class="kpi-icon bg-info-subtle text-info"><i class="bi bi-shield-check"></i></div>
        <div><div class="kpi-value text-capitalize">{{ $company?->verification_status ?? '—' }}</div><div class="kpi-label">Verification</div></div>
    </div></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        {{-- Employer profile --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Employer Account</h6>
            <div class="row g-3 small">
                <div class="col-md-6"><span class="text-muted d-block">Email</span><strong>{{ $user->email }}</strong></div>
                <div class="col-md-6"><span class="text-muted d-block">Phone</span><strong>{{ $user->phone ?? '—' }}</strong></div>
                <div class="col-md-6"><span class="text-muted d-block">Designation</span><strong>{{ $user->employerProfile?->designation ?? '—' }}{{ $user->employerProfile?->is_owner ? ' (Owner)' : '' }}</strong></div>
                <div class="col-md-6"><span class="text-muted d-block">Joined</span><strong>{{ $user->created_at->format('M d, Y') }}</strong></div>
                <div class="col-md-6"><span class="text-muted d-block">Account status</span><span class="status-badge status-{{ $user->status }}">{{ ucfirst($user->status) }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Roles</span>
                    @forelse($user->roles as $role)<span class="badge badge-soft-primary">{{ $role->display_name }}</span>@empty<span>—</span>@endforelse
                </div>
            </div>
        </div></div>

        {{-- Company details --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Company</h6>
            @if($company)
            <div class="d-flex align-items-center gap-3 mb-3">
                @if($company->logo)
                <img src="{{ asset('storage/' . $company->logo) }}" class="avatar-md" alt="">
                @else
                <div class="candidate-avatar" style="width:48px;height:48px;font-size:1.2rem;">{{ strtoupper(substr($company->name, 0, 1)) }}</div>
                @endif
                <div>
                    <div class="fw-semibold fs-5">{{ $company->name }}</div>
                    <div class="text-muted small">{{ $company->industry->name ?? '' }} {{ $company->company_size ? '· ' . $company->company_size : '' }}</div>
                </div>
                <span class="status-badge status-{{ $company->verification_status }} ms-auto">{{ ucfirst($company->verification_status) }}</span>
            </div>
            <div class="row g-3 small">
                <div class="col-md-6"><span class="text-muted d-block">Website</span><span>{{ $company->website ?? '—' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Email</span><span>{{ $company->email ?? '—' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Phone</span><span>{{ $company->phone ?? '—' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Headquarters</span><span>{{ $company->headquarters ?? '—' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Established</span><span>{{ $company->established_year ?? '—' }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Rating</span><span>{{ $company->rating ? number_format($company->rating, 1) . ' (' . $company->reviews_count . ' reviews)' : '—' }}</span></div>
            </div>
            @if($company->description)
            <p class="text-muted small mt-3 mb-0">{{ Str::limit($company->description, 300) }}</p>
            @endif
            @else
            <p class="text-muted mb-0">This employer has no company profile yet.</p>
            @endif
        </div></div>

        {{-- Recent jobs --}}
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0">Jobs</h6>
                @if($company)<a href="{{ route('admin.jobs.index') }}" class="small">View all jobs</a>@endif
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Title</th><th>Applicants</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($jobs->take(10) as $job)
                        <tr>
                            <td><a href="{{ route('admin.jobs.show', $job) }}" class="text-decoration-none">{{ $job->title }}</a></td>
                            <td>{{ $job->applications_count ?? 0 }}</td>
                            <td><span class="status-badge status-{{ $job->status }}">{{ ucfirst($job->status) }}</span></td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No jobs posted.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>

    <div class="col-lg-5">
        {{-- Verification info --}}
        @if($company)
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Verification</h6>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Status</span>
                <span class="status-badge status-{{ $company->verification_status }}">{{ ucfirst($company->verification_status) }}</span>
            </div>
            @if($company->verified_at)
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Verified at</span><span>{{ $company->verified_at->format('M d, Y') }}</span></div>
            @endif
            @if($verification)
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Reg. number</span><span>{{ $verification->registration_number ?? '—' }}</span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Tax ID</span><span>{{ $verification->tax_id ?? '—' }}</span></div>
            @if($verification->status)<div class="d-flex justify-content-between"><span class="text-muted">Review</span><span class="text-capitalize">{{ $verification->status }}</span></div>@endif
            @endif
            @if($company->verification_status !== 'verified')
            <form method="POST" action="{{ route('admin.employers.verify', $user) }}" class="mt-3" onsubmit="return confirm('Verify {{ addslashes($company->name) }}?')">
                @csrf
                <button class="btn btn-success btn-sm w-100"><i class="bi bi-patch-check me-1"></i>Verify Company</button>
            </form>
            @endif
            <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary btn-sm w-100 mt-2">Full Company Profile</a>
        </div></div>

        {{-- Documents --}}
        @if($company->documents->isNotEmpty())
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Documents ({{ $company->documents->count() }})</h6>
            <ul class="list-group list-group-flush">
                @foreach($company->documents as $doc)
                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                    <span class="small">{{ $doc->name ?? $doc->document_type ?? 'Document' }}</span>
                    <a href="{{ asset('storage/' . ($doc->file_path ?? $doc->path ?? '')) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                </li>
                @endforeach
            </ul>
        </div></div>
        @endif
        @endif

        {{-- Actions --}}
        <div class="card border-warning"><div class="card-body">
            <h6 class="card-title text-warning">Actions</h6>
            @if($user->status !== 'suspended' && $user->id !== auth()->id())
            <form method="POST" action="{{ route('admin.employers.suspend', $user) }}" onsubmit="return confirm('Suspend {{ addslashes($user->name) }}? They will lose access until reactivated.')">
                @csrf
                <button class="btn btn-warning btn-sm w-100"><i class="bi bi-slash-circle me-1"></i>Suspend Employer</button>
            </form>
            @elseif($user->id === auth()->id())
            <p class="text-muted small mb-0">You cannot suspend your own account.</p>
            @else
            <p class="text-muted small mb-0">This employer is currently suspended.</p>
            @endif
        </div></div>
    </div>
</div>
@endsection
