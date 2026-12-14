@extends('layouts.dashboard')
@section('title', 'Job Offers')
@section('page_title', 'Job Offers')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Offers</li>
@endsection

@php
    $statusLabels = ['draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'declined' => 'Declined', 'revoked' => 'Revoked'];
    $statusIcons = ['draft' => 'bi-pencil-square', 'sent' => 'bi-send', 'accepted' => 'bi-check-circle', 'declined' => 'bi-x-circle', 'revoked' => 'bi-slash-circle'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Job Offers</h4>
        <p class="text-muted mb-0">All offers extended to candidates. Read-only view.</p>
    </div>
</div>

{{-- Status filter --}}
<div class="btn-group btn-group-sm mb-3">
    <a href="{{ route('admin.offers.index') }}" class="btn {{ !request('status') ? 'btn-primary' : 'btn-outline-primary' }}">All</a>
    @foreach($statusLabels as $s => $label)
    <a href="{{ route('admin.offers.index', ['status' => $s]) }}" class="btn {{ request('status') === $s ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Candidate</th><th>Job</th><th>Company</th><th>Designation</th><th>Compensation</th><th>Joining</th><th>Valid Until</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($offers as $offer)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $offer->application?->candidate?->name ?? '—' }}</div>
                            <div class="text-muted small">{{ $offer->application?->candidate?->email }}</div>
                        </td>
                        <td>{{ $offer->application?->job?->title ?? '—' }}</td>
                        <td>{{ $offer->application?->job?->company?->name ?? '—' }}</td>
                        <td>{{ $offer->designation ?? '—' }}</td>
                        <td>
                            @if($offer->salary)
                                {{ $offer->salary_currency ?? 'INR' }} {{ number_format((float) $offer->salary) }}
                                @if($offer->salary_period)<span class="text-muted small">/ {{ $offer->salary_period }}</span>@endif
                            @else—@endif
                        </td>
                        <td>{{ $offer->joining_date?->format('d M Y') ?? '—' }}</td>
                        <td>
                            {{ $offer->valid_until?->format('d M Y') ?? '—' }}
                            @if($offer->valid_until && $offer->valid_until->isPast() && !in_array($offer->status, ['accepted','declined','revoked']))<span class="badge bg-danger-subtle text-danger">Expired</span>@endif
                        </td>
                        <td><span class="status-badge status-{{ $offer->status }}"><i class="bi {{ $statusIcons[$offer->status] ?? 'bi-tag' }} me-1"></i>{{ $statusLabels[$offer->status] ?? ucfirst($offer->status ?? '—') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">
                        <i class="bi bi-award display-4 d-block mb-2"></i>
                        No offers found.
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($offers->hasPages())
    <div class="card-footer">{{ $offers->links() }}</div>
    @endif
</div>
@endsection
