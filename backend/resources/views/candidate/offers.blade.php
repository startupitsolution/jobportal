@extends('layouts.dashboard')
@section('title', 'Job Offers')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Job Offers')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Offers</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@php
    $offerStatus = [
        'draft' => ['bi-pencil', 'Draft'],
        'sent' => ['bi-send', 'Awaiting Response'],
        'accepted' => ['bi-check-circle', 'Accepted'],
        'declined' => ['bi-x-circle', 'Declined'],
        'expired' => ['bi-clock-history', 'Expired'],
        'revoked' => ['bi-slash-circle', 'Revoked'],
    ];
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Job Offers</h4>
        <p class="text-muted mb-0">Review offer details and respond before the deadline.</p>
    </div>
    <span class="badge badge-soft-primary fs-6">{{ $offers->total() }} total</span>
</div>

@if($offers->isEmpty())
<div class="card"><div class="card-body">
    <div class="empty-state">
        <i class="bi bi-envelope-check"></i>
        <h5>No offers yet</h5>
        <p>When an employer extends an offer, it will show up here for you to accept or decline.</p>
        <a href="{{ route('jobs.index') }}" class="btn btn-primary">Browse Jobs</a>
    </div>
</div></div>
@else
<div class="row g-4">
    @foreach($offers as $offer)
    @php $meta = $offerStatus[$offer->status] ?? ['bi-circle', ucfirst($offer->status)]; @endphp
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 {{ $offer->status === 'sent' ? 'border-primary' : '' }}">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div class="min-w-0">
                        <h6 class="mb-1 text-truncate">{{ $offer->designation }}</h6>
                        <div class="text-muted small">{{ $offer->application->job->company?->name }} · {{ $offer->application->job->title }}</div>
                    </div>
                    <span class="status-badge status-{{ $offer->status }} flex-shrink-0"><i class="bi {{ $meta[0] }}"></i>{{ $meta[1] }}</span>
                </div>

                <div class="d-flex align-items-baseline gap-1 mb-3">
                    <span class="fs-4 fw-bold">{{ $offer->salary_currency ?? 'Rs.' }}{{ number_format($offer->salary) }}</span>
                    @if($offer->salary_period)<span class="text-muted">/ {{ $offer->salary_period }}</span>@endif
                </div>

                <div class="d-flex flex-column gap-1 small mb-3">
                    @if($offer->employment_type)<div><i class="bi bi-briefcase me-2 text-muted"></i>{{ ucfirst(str_replace('_',' ',$offer->employment_type)) }}</div>@endif
                    @if($offer->joining_date)<div><i class="bi bi-calendar-event me-2 text-muted"></i>Joining: {{ $offer->joining_date->format('d M Y') }}</div>@endif
                    @if($offer->valid_until)<div><i class="bi bi-hourglass me-2 text-muted"></i>Valid until: {{ $offer->valid_until->format('d M Y') }}</div>@endif
                    @if($offer->responded_at)<div><i class="bi bi-reply me-2 text-muted"></i>Responded: {{ $offer->responded_at->format('d M Y') }}</div>@endif
                </div>

                @if($offer->terms)
                <details class="mb-3">
                    <summary class="small fw-semibold text-primary" style="cursor:pointer">View offer terms</summary>
                    <p class="text-muted small mt-2 mb-0" style="white-space:pre-line">{{ $offer->terms }}</p>
                </details>
                @endif

                @if($offer->status === 'sent')
                <form method="POST" action="{{ route('candidate.offers.respond', $offer) }}" class="mt-auto">
                    @csrf
                    <input name="note" class="form-control form-control-sm mb-2" placeholder="Note to employer (optional)" maxlength="1000">
                    <div class="d-flex gap-2">
                        <button name="action" value="accept" class="btn btn-success flex-fill"><i class="bi bi-check-lg me-1"></i>Accept</button>
                        <button name="action" value="decline" class="btn btn-outline-danger flex-fill"><i class="bi bi-x-lg me-1"></i>Decline</button>
                    </div>
                </form>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>
<div class="mt-3 d-flex justify-content-center">{{ $offers->links() }}</div>
@endif
@endsection
