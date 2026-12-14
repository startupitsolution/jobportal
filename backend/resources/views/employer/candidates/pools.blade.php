@extends('layouts.dashboard')
@section('title', 'Talent Pools')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Talent Pools')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Talent Pools</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-800">Talent Pools</h4>
        <p class="text-muted mb-0">Group and organise promising candidates</p>
    </div>
    <a href="{{ route('employer.candidates.index') }}" class="btn btn-outline-primary"><i class="bi bi-search me-1"></i>Find Candidates</a>
</div>

<div class="row g-4">
    {{-- Create pool --}}
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h6 class="card-title">Create Talent Pool</h6>
            <form method="POST" action="{{ route('employer.talent-pools.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Pool Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" maxlength="100" placeholder="e.g. Senior React Developers" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3" maxlength="500" placeholder="Optional notes about this pool">{{ old('description') }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus me-1"></i>Create Pool</button>
            </form>
        </div></div>
    </div>

    {{-- Pools list --}}
    <div class="col-lg-8">
        <div class="row g-3">
            @forelse($pools as $pool)
            <div class="col-md-6">
                <div class="card h-100"><div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="mb-1">{{ $pool->name }}</h6>
                            <span class="badge bg-light text-dark border"><i class="bi bi-people me-1"></i>{{ $pool->members->count() }} member{{ $pool->members->count() === 1 ? '' : 's' }}</span>
                        </div>
                        <i class="bi bi-collection text-muted fs-4"></i>
                    </div>
                    @if($pool->description)<p class="text-muted small mb-3">{{ $pool->description }}</p>@else<div class="mb-3"></div>@endif
                    @if($pool->members->count())
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach($pool->members->take(6) as $member)
                        @php $memberUser = $member->user ?? $member; @endphp
                        <a href="{{ route('employer.candidates.show', $memberUser) }}" class="text-decoration-none" title="{{ $memberUser->name }}">
                            <div class="candidate-avatar sm" style="width:32px;height:32px;font-size:.8rem;">
                                @if($memberUser->avatar)<img src="{{ asset('storage/'.$memberUser->avatar) }}" alt="">@else{{ strtoupper(substr($memberUser->name ?? '?',0,1)) }}@endif
                            </div>
                        </a>
                        @endforeach
                        @if($pool->members->count() > 6)<span class="badge bg-light text-dark border align-self-center">+{{ $pool->members->count() - 6 }}</span>@endif
                    </div>
                    @endif
                    <button class="btn btn-outline-secondary btn-sm w-100" data-bs-toggle="collapse" data-bs-target="#pool-{{ $pool->id }}">
                        <i class="bi bi-list-ul me-1"></i>View Members
                    </button>
                    <div class="collapse mt-3" id="pool-{{ $pool->id }}">
                        <div class="list-group list-group-flush border rounded">
                            @forelse($pool->members as $member)
                            @php $memberUser = $member->user ?? $member; @endphp
                            <a href="{{ route('employer.candidates.show', $memberUser) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-2">
                                <div class="candidate-avatar sm" style="width:28px;height:28px;font-size:.75rem;">
                                    @if($memberUser->avatar)<img src="{{ asset('storage/'.$memberUser->avatar) }}" alt="">@else{{ strtoupper(substr($memberUser->name ?? '?',0,1)) }}@endif
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-truncate">{{ $memberUser->name }}</div>
                                    <div class="text-muted xsmall text-truncate">{{ $memberUser->candidateProfile?->headline ?? '' }}</div>
                                </div>
                            </a>
                            @empty
                            <div class="list-group-item text-muted small text-center py-3">No members yet</div>
                            @endforelse
                        </div>
                    </div>
                </div></div>
            </div>
            @empty
            <div class="col-12">
                <div class="card"><div class="card-body">
                    <div class="empty-state py-5">
                        <i class="bi bi-collection"></i>
                        <h6 class="fw-700">No talent pools yet</h6>
                        <p class="text-muted small mb-0">Create a pool to shortlist and organise candidates for future openings.</p>
                    </div>
                </div></div>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
