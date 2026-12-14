@extends('layouts.dashboard')
@section('title', 'Offer Details')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Offer Details')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.offers.index') }}">Offers</a></li>
    <li class="breadcrumb-item active">{{ $offer->offer_number ?? 'OFR-'.str_pad($offer->id, 4, '0', STR_PAD_LEFT) }}</li>
@endsection

@php
    $statusLabels = ['draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'declined' => 'Declined', 'revoked' => 'Revoked'];
    $stages = ['draft', 'sent', 'responded'];
    $currentIdx = in_array($offer->status, ['accepted', 'declined']) ? 2 : array_search($offer->status, ['draft', 'sent']) !== false ? array_search($offer->status, ['draft', 'sent']) : -1;
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Offer {{ $offer->offer_number ?? 'OFR-'.str_pad($offer->id, 4, '0', STR_PAD_LEFT) }}</h4>
        <p class="text-muted mb-0">
            Created {{ $offer->created_at->format('d M Y') }}
            @if($offer->responded_at) · Responded {{ $offer->responded_at->format('d M Y') }}@endif
        </p>
    </div>
    <span class="status-badge status-{{ $offer->status }} fs-6">{{ $statusLabels[$offer->status] ?? ucfirst($offer->status) }}</span>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Candidate & job --}}
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">Candidate & Role</h6></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted small">Candidate</div>
                        <div class="fw-semibold">{{ $offer->application->candidate->name ?? '—' }}</div>
                        <div class="text-muted small">{{ $offer->application->candidate->email ?? '' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Job</div>
                        <div class="fw-semibold">{{ $offer->application->job->title ?? '—' }}</div>
                        <div class="text-muted small">{{ $offer->application->job->company->name ?? '' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Application Status</div>
                        <span class="status-badge status-{{ $offer->application->status }}">{{ str_replace('_', ' ', $offer->application->status) }}</span>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Applied On</div>
                        <div>{{ $offer->application->applied_at?->format('d M Y') ?? '—' }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Compensation --}}
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">Compensation & Terms</h6></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="text-muted small">Designation</div>
                        <div class="fw-semibold fs-5">{{ $offer->designation }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Salary</div>
                        <div class="fw-semibold fs-5">
                            @if($offer->salary)
                                {{ $offer->salary_currency ?? 'INR' }} {{ number_format((float) $offer->salary) }}
                                @if($offer->salary_period ?? null)<span class="fs-6 text-muted">/ {{ $offer->salary_period }}</span>@endif
                            @else—@endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Joining Date</div>
                        <div class="fw-semibold">{{ $offer->joining_date?->format('d M Y') ?? 'To be confirmed' }}</div>
                    </div>
                    @if($offer->work_location ?? null)
                    <div class="col-md-6">
                        <div class="text-muted small">Work Location</div>
                        <div>{{ $offer->work_location }}</div>
                    </div>
                    @endif
                    @if($offer->employment_type ?? null)
                    <div class="col-md-6">
                        <div class="text-muted small">Employment Type</div>
                        <div>{{ ucfirst(str_replace('_', ' ', $offer->employment_type)) }}</div>
                    </div>
                    @endif
                    @if($offer->valid_until ?? $offer->expires_at ?? null)
                    <div class="col-12">
                        <div class="text-muted small">Valid Until</div>
                        <div>{{ ($offer->valid_until ?? $offer->expires_at)?->format('d M Y') }}</div>
                    </div>
                    @endif
                </div>
                @if($offer->terms ?? null)
                <hr>
                <div class="text-muted small mb-1">Terms & Conditions</div>
                <div class="text-body" style="white-space: pre-wrap">{{ $offer->terms }}</div>
                @endif
                @if($offer->offer_letter ?? null)
                <hr>
                <div class="text-muted small mb-1">Offer Letter</div>
                <div class="border rounded p-3 bg-light" style="white-space: pre-wrap">{{ $offer->offer_letter }}</div>
                @endif
                @if(!($offer->terms ?? null) && !($offer->offer_letter ?? null) && !($offer->offer_letter_path ?? null))
                <hr>
                <p class="text-muted small mb-0">No offer letter or terms attached to this offer.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Status timeline --}}
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">Status</h6></div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="d-flex gap-2 mb-3">
                        <i class="bi bi-{{ $currentIdx >= 0 ? 'check-circle-fill text-success' : 'circle text-muted' }}"></i>
                        <div><div class="fw-semibold">Drafted</div><div class="text-muted small">{{ $offer->created_at->format('d M Y, h:i A') }}</div></div>
                    </li>
                    <li class="d-flex gap-2 mb-3">
                        <i class="bi bi-{{ $currentIdx >= 1 ? 'check-circle-fill text-success' : 'circle text-muted' }}"></i>
                        <div>
                            <div class="fw-semibold">Sent to Candidate</div>
                            <div class="text-muted small">{{ $offer->sent_at?->format('d M Y, h:i A') ?? 'Not sent yet' }}</div>
                        </div>
                    </li>
                    <li class="d-flex gap-2">
                        <i class="bi bi-{{ $currentIdx >= 2 ? 'check-circle-fill text-'.($offer->status === 'accepted' ? 'success' : ($offer->status === 'declined' ? 'danger' : 'primary')) : 'circle text-muted' }}"></i>
                        <div>
                            <div class="fw-semibold">Response</div>
                            <div class="text-muted small">
                                @if(in_array($offer->status, ['accepted', 'declined']))
                                    {{ ucfirst($offer->status) }} · {{ $offer->responded_at?->format('d M Y, h:i A') }}
                                @elseif($offer->status === 'revoked')
                                    Revoked
                                @else
                                    Awaiting response
                                @endif
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Actions --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Actions</h6></div>
            <div class="card-body d-grid gap-2">
                @if($offer->status === 'draft')
                <form method="POST" action="{{ route('employer.offers.send', $offer) }}" onsubmit="return confirm('Send this offer to the candidate? They will be notified by email/in-app.');">
                    @csrf
                    <button class="btn btn-success w-100"><i class="bi bi-send me-1"></i>Send Offer</button>
                </form>
                @endif
                @if(!in_array($offer->status, ['accepted', 'declined', 'revoked']))
                <form method="POST" action="{{ route('employer.offers.revoke', $offer) }}" onsubmit="return confirm('Revoke this offer? This cannot be undone.');">
                    @csrf
                    <button class="btn btn-outline-danger w-100"><i class="bi bi-slash-circle me-1"></i>Revoke Offer</button>
                </form>
                @endif
                <a href="{{ route('employer.applicants.show', $offer->application) }}" class="btn btn-outline-primary w-100"><i class="bi bi-person-lines-fill me-1"></i>View Application</a>
                <a href="{{ route('employer.offers.index') }}" class="btn btn-outline-secondary w-100"><i class="bi bi-arrow-left me-1"></i>Back to Offers</a>
                @if($offer->status === 'draft')
                <p class="text-muted small mb-0">Review all details before sending — the candidate will be notified immediately.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
