@extends('layouts.dashboard')
@section('title', 'Company Profile')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Company Profile')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Company Profile</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Company Profile</h4>
        <p class="text-muted mb-0">Manage your public employer brand and verification status.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employer.company.verification') }}" class="btn btn-outline-primary"><i class="bi bi-patch-check me-1"></i>Verification</a>
        <a href="{{ route('employer.company.edit') }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit Profile</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Header card --}}
        <div class="card mb-4 overflow-hidden">
            @if($company->cover_image)
            <div style="height:140px;background:url('{{ asset('storage/'.$company->cover_image) }}') center/cover"></div>
            @endif
            <div class="card-body {{ $company->cover_image ? 'pt-0' : '' }}">
                <div class="d-flex align-items-end gap-4 flex-wrap {{ $company->cover_image ? 'mt-n5' : '' }}">
                    <div class="company-logo-lg border bg-white shadow-sm" style="{{ $company->cover_image ? '' : 'margin:0 auto 1rem;' }}">
                        @if($company->logo)
                            <img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }}">
                        @else
                            {{ strtoupper(substr($company->name, 0, 1)) }}
                        @endif
                    </div>
                    <div class="flex-grow-1">
                        <h4 class="mb-1">
                            {{ $company->name }}
                            @if($company->verification_status === 'verified')<i class="bi bi-patch-check-fill text-primary" title="Verified company"></i>@endif
                        </h4>
                        <div class="text-muted mb-2">{{ $company->industry?->name ?? 'Industry not set' }}{{ $company->headquarters ? ' · '.$company->headquarters : '' }}</div>
                        <div class="d-flex gap-2 flex-wrap">
                            <span class="status-badge status-{{ $company->verification_status }}">{{ ucfirst($company->verification_status) }}</span>
                            <span class="status-badge status-{{ $company->status }}">{{ ucfirst($company->status) }}</span>
                            @if($company->website)<a href="{{ $company->website }}" target="_blank" class="badge badge-soft-info text-decoration-none"><i class="bi bi-globe me-1"></i>{{ parse_url($company->website, PHP_URL_HOST) ?: $company->website }}</a>@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- About --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">About</h6>
            @if($company->description)
                <p class="mb-0" style="white-space:pre-line">{{ $company->description }}</p>
            @else
                <p class="text-muted mb-0">No description added yet. <a href="{{ route('employer.company.edit') }}">Add one</a> to attract more candidates.</p>
            @endif
        </div></div>

        {{-- Details --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Company Details</h6>
            <div class="row g-3">
                <div class="col-md-6"><div class="info-label">Company Size</div><div class="info-value">{{ $company->company_size ?? '-' }}</div></div>
                <div class="col-md-6"><div class="info-label">Founded</div><div class="info-value">{{ $company->established_year ?? '-' }}</div></div>
                <div class="col-md-6"><div class="info-label">Headquarters</div><div class="info-value">{{ $company->headquarters ?? '-' }}</div></div>
                <div class="col-md-6"><div class="info-label">Email</div><div class="info-value">{{ $company->email ?? '-' }}</div></div>
                <div class="col-md-6"><div class="info-label">Phone</div><div class="info-value">{{ $company->phone ?? '-' }}</div></div>
                <div class="col-md-6"><div class="info-label">GST Number</div><div class="info-value">{{ $company->gst_number ?? '-' }}</div></div>
            </div>
            @if(!empty($company->social_links) && is_array($company->social_links))
            <hr>
            <h6 class="card-title fs-13">Social Links</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach($company->social_links as $network => $url)
                    @if($url)<a href="{{ $url }}" target="_blank" class="badge badge-soft-secondary text-decoration-none text-capitalize"><i class="bi bi-{{ $network === 'twitter' ? 'twitter-x' : $network }} me-1"></i>{{ $network }}</a>@endif
                @endforeach
            </div>
            @endif
        </div></div>

        {{-- Documents --}}
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0">Verification Documents</h6>
                <a href="{{ route('employer.company.verification') }}" class="small fw-semibold">Manage</a>
            </div>
            @forelse($company->documents as $doc)
            <div class="doc-item">
                <i class="bi bi-file-earmark-text fs-4 text-primary"></i>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $doc->title ?? $doc->file_name }}</div>
                    <div class="text-muted xsmall">{{ $doc->file_name }}</div>
                </div>
                <span class="status-badge status-{{ $doc->status ?? 'pending' }}">{{ ucfirst($doc->status ?? 'pending') }}</span>
            </div>
            @empty
            <p class="text-muted small mb-0">No documents uploaded. <a href="{{ route('employer.company.verification') }}">Submit for verification</a> to earn the verified badge.</p>
            @endforelse
        </div></div>
    </div>

    <div class="col-lg-4">
        {{-- Verification status --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Verification Status</h6>
            @if($company->verification_status === 'verified')
                <div class="alert alert-success small mb-0"><i class="bi bi-patch-check-fill me-1"></i> Your company is verified. Candidates see a verified badge.</div>
            @elseif($company->verification_status === 'pending')
                <div class="alert alert-warning small mb-0"><i class="bi bi-clock me-1"></i> Verification is pending review.</div>
            @elseif($company->verification_status === 'rejected')
                <div class="alert alert-danger small mb-0">Verification was rejected. Update your documents and resubmit.</div>
            @else
                <div class="alert alert-info small mb-0">Submit documents to get verified and build trust with candidates.</div>
            @endif
            <a href="{{ route('employer.company.verification') }}" class="btn btn-outline-primary btn-sm w-100 mt-3"><i class="bi bi-patch-check me-1"></i>Go to Verification</a>
        </div></div>

        {{-- Company stats --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Company Stats</h6>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Jobs Posted</span><strong>{{ $company->jobs()->count() }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Team Members</span><strong>{{ $company->members()->count() }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Followers</span><strong>{{ $company->followers()->count() }}</strong></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Reviews</span><strong>{{ $company->reviews()->count() }}</strong></div>
        </div></div>

        {{-- Quick links --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">Quick Links</h6>
            <div class="d-grid gap-2">
                <a href="{{ route('employer.jobs.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-briefcase me-1"></i>Manage Jobs</a>
                <a href="{{ route('employer.team.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-people me-1"></i>Team Members</a>
                <a href="{{ route('employer.analytics.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bar-chart me-1"></i>Analytics</a>
            </div>
        </div></div>
    </div>
</div>
@endsection
