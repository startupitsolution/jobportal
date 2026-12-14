@extends('layouts.dashboard')
@section('title', 'Company Reviews')
@section('page_title', 'Review Moderation')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.companies.index') }}">Companies</a></li>
    <li class="breadcrumb-item active">Reviews</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Company Reviews</h4>
        <p class="text-muted mb-0">Moderate candidate-submitted company reviews</p>
    </div>
</div>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body py-3">
    <form method="GET" action="{{ route('admin.companies.reviews') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['pending','approved','rejected'] as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('admin.companies.reviews') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Reviewer</th>
                        <th>Company</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reviews as $review)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-initials" style="width:32px;height:32px;font-size:.75rem">{{ strtoupper(substr($review->user?->name ?? 'A',0,1)) }}</span>
                                <div>
                                    <div class="fw-semibold small">{{ $review->user?->name ?? 'Anonymous' }}</div>
                                    <div class="text-muted xsmall">{{ $review->user?->email ?? '' }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($review->company)
                            <a href="{{ route('admin.companies.show', $review->company) }}" class="text-decoration-none fw-semibold">{{ $review->company->name }}</a>
                            @else - @endif
                        </td>
                        <td><span class="text-warning">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', max(0, 5 - $review->rating)) }}</span> <span class="text-muted small">{{ $review->rating }}/5</span></td>
                        <td style="max-width:280px">
                            @if($review->title)<div class="fw-semibold small">{{ $review->title }}</div>@endif
                            <div class="text-muted small text-truncate">{{ $review->review ?? '-' }}</div>
                        </td>
                        <td><span class="badge {{ $review->status === 'approved' ? 'bg-success' : ($review->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($review->status ?? 'pending') }}</span></td>
                        <td class="text-muted small">{{ $review->created_at->format('M d, Y') }}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <form method="POST" action="{{ route('admin.companies.reviews.moderate', $review) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="approved">
                                    <button class="btn btn-sm btn-outline-success" title="Approve"><i class="bi bi-check-lg"></i></button>
                                </form>
                                <form method="POST" action="{{ route('admin.companies.reviews.moderate', $review) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="rejected">
                                    <button class="btn btn-sm btn-outline-danger" title="Reject"><i class="bi bi-x-lg"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-chat-square-text d-block fs-2 mb-2"></i>
                        No reviews found.
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($reviews->hasPages())
    <div class="card-footer">{{ $reviews->links() }}</div>
    @endif
</div>
@endsection
