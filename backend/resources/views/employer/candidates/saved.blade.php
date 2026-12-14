@extends('layouts.dashboard')
@section('title', 'Saved Candidates')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Saved Candidates')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Saved Candidates</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-800">Saved Candidates</h4>
        <p class="text-muted mb-0">{{ $saved->total() }} candidate{{ $saved->total() === 1 ? '' : 's' }} saved</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employer.talent-pools.index') }}" class="btn btn-outline-primary"><i class="bi bi-collection me-1"></i>Talent Pools</a>
        <a href="{{ route('employer.candidates.index') }}" class="btn btn-primary"><i class="bi bi-search me-1"></i>Find Candidates</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card"><div class="card-body p-0">
            <div class="list-group list-group-flush">
                @forelse($saved as $savedCandidate)
                @php
                    $profile = $savedCandidate->candidateProfile;
                    $candidate = $profile?->user;
                @endphp
                @if($candidate)
                <div class="list-group-item d-flex align-items-center gap-3">
                    <a href="{{ route('employer.candidates.show', $candidate) }}" class="text-decoration-none">
                        <div class="candidate-avatar sm">
                            @if($candidate->avatar)<img src="{{ asset('storage/'.$candidate->avatar) }}" alt="">@else{{ strtoupper(substr($candidate->name ?? '?', 0, 1)) }}@endif
                        </div>
                    </a>
                    <div class="flex-grow-1 min-w-0">
                        <a href="{{ route('employer.candidates.show', $candidate) }}" class="fw-semibold text-dark text-decoration-none">{{ $candidate->name }}</a>
                        <div class="text-muted small text-truncate">{{ $profile?->headline ?? 'Professional' }}</div>
                        <div class="text-muted xsmall">
                            @if($profile?->current_location){{ $profile->current_location }} · @endif
                            @if($profile?->skills?->count()){{ $profile->skills->take(3)->pluck('name')->implode(', ') }}@endif
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('employer.candidates.show', $candidate) }}" class="btn btn-outline-primary btn-sm">View</a>
                        <form method="POST" action="{{ route('employer.candidates.unsave', $candidate) }}" onsubmit="return confirm('Remove this candidate from your saved list?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm" title="Remove"><i class="bi bi-bookmark-x"></i></button>
                        </form>
                    </div>
                </div>
                @endif
                @empty
                <div class="empty-state py-5">
                    <i class="bi bi-bookmark-star"></i>
                    <h6 class="fw-700">No saved candidates yet</h6>
                    <p class="text-muted small mb-3">Save candidates while searching to shortlist them here.</p>
                    <a href="{{ route('employer.candidates.index') }}" class="btn btn-primary btn-sm">Find Candidates</a>
                </div>
                @endforelse
            </div>
        </div></div>
        <div class="mt-3">{{ $saved->links() }}</div>
    </div>

    <div class="col-lg-4">
        {{-- Talent pools summary --}}
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Talent Pools</h6>
                <a href="{{ route('employer.talent-pools.index') }}" class="small">Manage</a>
            </div>
            @forelse($pools as $pool)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <div>
                    <div class="fw-semibold">{{ $pool->name }}</div>
                    <div class="text-muted xsmall">{{ $pool->members_count ?? $pool->members?->count() ?? 0 }} member{{ ($pool->members_count ?? $pool->members?->count() ?? 0) === 1 ? '' : 's' }}</div>
                </div>
                <a href="{{ route('employer.talent-pools.index') }}" class="btn btn-outline-secondary btn-sm">View</a>
            </div>
            @empty
            <p class="text-muted small mb-0">No talent pools yet. <a href="{{ route('employer.talent-pools.index') }}">Create one</a> to organise candidates.</p>
            @endforelse
        </div></div>
    </div>
</div>
@endsection
