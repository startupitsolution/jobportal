@extends('layouts.dashboard')
@section('title', 'Followed Companies')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Followed Companies')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Followed Companies</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Followed Companies</h4>
        <p class="text-muted mb-0">Companies you follow — new jobs from them are easier to spot.</p>
    </div>
    <a href="{{ route('companies.index') }}" class="btn btn-primary"><i class="bi bi-building me-1"></i>Explore Companies</a>
</div>

@if($companies->isEmpty())
<div class="card"><div class="card-body">
    <div class="empty-state">
        <i class="bi bi-building"></i>
        <h5>Not following anyone yet</h5>
        <p>Follow companies to stay updated on their openings and updates.</p>
        <a href="{{ route('companies.index') }}" class="btn btn-primary">Discover Companies</a>
    </div>
</div></div>
@else
<div class="row g-4">
    @foreach($companies as $company)
    <div class="col-md-6 col-xl-4">
        <div class="company-card card h-100">
            <div class="card-body">
                <a href="{{ route('companies.show', $company) }}" class="text-decoration-none text-dark">
                    <div class="company-logo-wrap" style="background:var(--gradient-soft)">
                        @if($company->logo)
                            <img src="{{ asset('storage/'.$company->logo) }}" alt="{{ $company->name }}">
                        @else
                            <div class="company-avatar">{{ strtoupper(substr($company->name, 0, 1)) }}</div>
                        @endif
                    </div>
                    <div class="company-info">
                        <div class="company-name justify-content-center">
                            {{ $company->name }}
                            @if($company->verification_status === 'verified')<i class="bi bi-patch-check-fill text-primary ms-1"></i>@endif
                        </div>
                        <div class="company-meta">{{ $company->industry?->name ?? 'Company' }}</div>
                    </div>
                </a>
                <div class="d-flex justify-content-center gap-3 mt-3 small text-muted">
                    <span><i class="bi bi-briefcase me-1"></i>{{ $company->jobs_count }} open jobs</span>
                    <span><i class="bi bi-person-plus me-1"></i>{{ number_format($company->followers_count ?? 0) }} followers</span>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <a href="{{ route('companies.show', $company) }}" class="btn btn-sm btn-outline-primary flex-fill">View Profile</a>
                    <button class="btn btn-sm btn-primary follow-btn flex-fill" data-url="{{ route('companies.follow', $company) }}" data-following="true">
                        <i class="bi bi-check-lg"></i> Following
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
<div class="mt-3 d-flex justify-content-center">{{ $companies->links() }}</div>
@endif
@endsection
