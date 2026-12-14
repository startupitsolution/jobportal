@extends('layouts.dashboard')
@section('title', $company->name)
@section('page_title', 'Company Details')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.companies.index') }}">Companies</a></li>
    <li class="breadcrumb-item active">{{ $company->name }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">{{ $company->name }}</h4>
        <p class="text-muted mb-0">Company profile and management</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('admin.companies.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Profile card --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex align-items-center gap-4 mb-4">
                <div class="company-logo-lg">
                    @if($company->logo)<img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }}">@else{{ strtoupper(substr($company->name,0,1)) }}@endif
                </div>
                <div>
                    <h4 class="mb-1">{{ $company->name }}
                        @if($company->verification_status === 'verified')<i class="bi bi-patch-check-fill text-primary"></i>@endif
                    </h4>
                    <div class="text-muted">{{ $company->industry?->name ?? 'Industry not set' }}</div>
                    <div class="d-flex gap-2 mt-2">
                        <span class="status-badge status-{{ $company->verification_status }}">{{ ucfirst($company->verification_status ?? 'none') }}</span>
                        <span class="status-badge status-{{ $company->status }}">{{ ucfirst($company->status) }}</span>
                        @if($company->is_featured)<span class="badge badge-soft-accent"><i class="bi bi-star-fill me-1"></i>Featured</span>@endif
                    </div>
                </div>
            </div>
            <p style="white-space:pre-line">{{ $company->description ?: 'No description added.' }}</p>
            <div class="row g-3">
                <div class="col-md-6"><div class="text-muted small text-uppercase">Email</div><div class="fw-semibold">{{ $company->email ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted small text-uppercase">Phone</div><div class="fw-semibold">{{ $company->phone ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted small text-uppercase">Website</div><div class="fw-semibold">@if($company->website)<a href="{{ $company->website }}" target="_blank" rel="noopener">{{ $company->website }}</a>@else-@endif</div></div>
                <div class="col-md-6"><div class="text-muted small text-uppercase">Headquarters</div><div class="fw-semibold">{{ $company->headquarters ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted small text-uppercase">Company Size</div><div class="fw-semibold">{{ $company->company_size ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted small text-uppercase">Established</div><div class="fw-semibold">{{ $company->established_year ?? '-' }}</div></div>
            </div>
        </div></div>

        {{-- Verification info --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0">Verification</h6>
                <span class="status-badge status-{{ $company->verification_status }}">{{ ucfirst($company->verification_status ?? 'none') }}</span>
            </div>
            @php $verification = $company->verification; @endphp
            @if($verification)
            <div class="row g-3 mb-3">
                <div class="col-md-6"><div class="text-muted small text-uppercase">Registration Number</div><div class="fw-semibold">{{ $verification->registration_number ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted small text-uppercase">Tax ID</div><div class="fw-semibold">{{ $verification->tax_id ?? '-' }}</div></div>
                <div class="col-md-6"><div class="text-muted small text-uppercase">Status</div><div class="fw-semibold">{{ ucfirst($verification->status ?? '-') }}</div></div>
                <div class="col-md-6"><div class="text-muted small text-uppercase">Reviewed</div><div class="fw-semibold">{{ $verification->reviewed_at?->format('M d, Y H:i') ?? '-' }}</div></div>
            </div>
            @if($verification->rejection_reason)<div class="alert alert-danger small mb-0"><strong>Rejection reason:</strong> {{ $verification->rejection_reason }}</div>@endif
            @else
            <p class="text-muted mb-0">No verification request submitted.</p>
            @endif
            @if($company->verification_status !== 'verified')
            <div class="d-flex gap-2 mt-3">
                <form method="POST" action="{{ route('admin.companies.verify', $company) }}">
                    @csrf
                    <button class="btn btn-success btn-sm" onclick="return confirm('Mark this company as verified?')"><i class="bi bi-patch-check me-1"></i>Verify Company</button>
                </form>
                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="collapse" data-bs-target="#rejectForm"><i class="bi bi-x-circle me-1"></i>Reject</button>
            </div>
            <div class="collapse mt-3" id="rejectForm">
                <form method="POST" action="{{ route('admin.companies.reject-verification', $company) }}" class="d-flex gap-2">
                    @csrf
                    <input name="reason" class="form-control" placeholder="Rejection reason (required)" required maxlength="500">
                    <button class="btn btn-danger">Submit</button>
                </form>
            </div>
            @endif
        </div></div>

        {{-- Documents --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title mb-3">Verification Documents</h6>
            @forelse($company->documents as $doc)
            <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                <i class="bi bi-file-earmark fs-4 text-muted"></i>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $doc->title }}</div>
                    <div class="text-muted small">{{ $doc->file_name }}</div>
                </div>
                <span class="badge bg-secondary">{{ $doc->type }}</span>
                <span class="badge {{ $doc->status === 'approved' ? 'bg-success' : ($doc->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($doc->status ?? 'pending') }}</span>
            </div>
            @empty
            <p class="text-muted mb-0">No documents uploaded.</p>
            @endforelse
        </div></div>

        {{-- Jobs --}}
        <div class="card"><div class="card-body p-0">
            <div class="card-body pb-0 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0">Recent Jobs</h6>
                <span class="badge badge-soft-primary">{{ $jobs->count() }} shown</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Title</th><th>Category</th><th>Applications</th><th>Status</th><th>Posted</th></tr></thead>
                    <tbody>
                        @forelse($jobs as $job)
                        <tr>
                            <td><a href="{{ route('admin.jobs.show', $job) }}" class="fw-semibold text-decoration-none">{{ $job->title }}</a></td>
                            <td>{{ $job->category?->name ?? '-' }}</td>
                            <td>{{ $job->applications_count }}</td>
                            <td><span class="status-badge status-{{ $job->status }}">{{ ucfirst($job->status) }}</span></td>
                            <td class="text-muted small">{{ $job->created_at->format('M d, Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No jobs posted by this company.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>

    <div class="col-lg-4">
        {{-- Stats --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="mb-3">Stats</h6>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Jobs Posted</span><strong>{{ $company->jobs_count ?? $company->jobs()->count() }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Team Members</span><strong>{{ $company->members_count ?? $company->members()->count() }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Followers</span><strong>{{ $company->followers_count ?? $company->followers()->count() }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Reviews</span><strong>{{ $company->reviews_count ?? $company->reviews()->count() }}</strong></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Rating</span><strong>{{ $company->rating ? number_format($company->rating, 1) : '-' }}</strong></div>
        </div></div>

        {{-- Status actions --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="mb-3">Actions</h6>
            <div class="d-grid gap-2">
                <form method="POST" action="{{ route('admin.companies.feature', $company) }}">
                    @csrf
                    <button class="btn {{ $company->is_featured ? 'btn-outline-warning' : 'btn-outline-primary' }} w-100">
                        <i class="bi bi-star me-1"></i>{{ $company->is_featured ? 'Remove Featured' : 'Mark Featured' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.companies.status', $company) }}">
                    @csrf
                    @if($company->status === 'active')
                        <input type="hidden" name="status" value="suspended">
                        <button class="btn btn-outline-danger w-100" onclick="return confirm('Suspend this company?')"><i class="bi bi-pause-circle me-1"></i>Suspend Company</button>
                    @else
                        <input type="hidden" name="status" value="active">
                        <button class="btn btn-outline-success w-100"><i class="bi bi-play-circle me-1"></i>Activate Company</button>
                    @endif
                </form>
            </div>
        </div></div>

        {{-- Team members --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="mb-3">Team Members</h6>
            @forelse($company->members->take(8) as $member)
            <div class="d-flex align-items-center gap-2 py-2 border-bottom">
                <span class="avatar-initials" style="width:32px;height:32px;font-size:.75rem">{{ strtoupper(substr($member->user?->name ?? 'U',0,1)) }}</span>
                <div class="flex-grow-1">
                    <div class="fw-semibold small">{{ $member->user?->name ?? 'Unknown' }}</div>
                    <div class="text-muted xsmall">{{ $member->role }}</div>
                </div>
            </div>
            @empty
            <p class="text-muted mb-0">No team members.</p>
            @endforelse
        </div></div>

        {{-- Reviews --}}
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Recent Reviews</h6>
                <a href="{{ route('admin.companies.reviews') }}" class="small">Moderation queue</a>
            </div>
            @forelse($reviews as $review)
            <div class="py-2 border-bottom">
                <div class="d-flex justify-content-between">
                    <span class="fw-semibold small">{{ $review->user?->name ?? 'Anonymous' }}</span>
                    <span class="text-warning small">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                </div>
                <p class="text-muted small mb-1">{{ \Illuminate\Support\Str::limit($review->review ?? $review->title, 120) }}</p>
                <span class="badge {{ $review->status === 'approved' ? 'bg-success' : ($review->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($review->status ?? 'pending') }}</span>
            </div>
            @empty
            <p class="text-muted mb-0">No reviews yet.</p>
            @endforelse
        </div></div>
    </div>
</div>
@endsection
