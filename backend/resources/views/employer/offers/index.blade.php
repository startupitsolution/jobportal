@extends('layouts.dashboard')
@section('title', 'Offers')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Offers')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Offers</li>
@endsection

@php
    $company = auth()->user()->company();
    $offerableApplications = \App\Models\JobApplication::with(['job', 'candidate'])
        ->whereHas('job', fn ($q) => $q->where('company_id', $company->id))
        ->whereIn('status', ['interview_scheduled', 'interviewed', 'shortlisted', 'offered', 'selected'])
        ->latest('applied_at')->take(100)->get();
    $statusLabels = ['draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'declined' => 'Declined', 'revoked' => 'Revoked'];
    $statusIcons = ['draft' => 'bi-pencil-square', 'sent' => 'bi-send', 'accepted' => 'bi-check-circle', 'declined' => 'bi-x-circle', 'revoked' => 'bi-slash-circle'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Job Offers</h4>
        <p class="text-muted mb-0">Draft, send and track offer letters for candidates.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createOfferModal">
        <i class="bi bi-plus-lg me-1"></i>Create Offer
    </button>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Offer #</th><th>Candidate</th><th>Job</th><th>Designation</th><th>Compensation</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($offers as $offer)
                    <tr>
                        <td class="fw-semibold">{{ $offer->offer_number ?? 'OFR-'.str_pad($offer->id, 4, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($offer->application->candidate?->avatar)
                                    <img src="{{ asset('storage/'.$offer->application->candidate->avatar) }}" class="rounded-circle" width="30" height="30" style="object-fit:cover" alt="">
                                @else
                                    <div class="candidate-avatar sm" style="width:30px;height:30px;font-size:.75rem">{{ strtoupper(substr($offer->application->candidate?->name ?? 'C',0,1)) }}</div>
                                @endif
                                <div>
                                    <div class="fw-semibold">{{ $offer->application->candidate->name ?? '—' }}</div>
                                    <div class="text-muted small">{{ $offer->application->candidate->email ?? '' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="small">{{ $offer->application->job->title ?? '—' }}</td>
                        <td>{{ $offer->designation }}</td>
                        <td>
                            @if($offer->salary)
                                {{ $offer->salary_currency ?? 'INR' }} {{ number_format((float) $offer->salary) }}
                                @if($offer->salary_period ?? null)<span class="text-muted small">/ {{ $offer->salary_period }}</span>@endif
                            @else—@endif
                        </td>
                        <td><span class="status-badge status-{{ $offer->status }}"><i class="bi {{ $statusIcons[$offer->status] ?? 'bi-tag' }} me-1"></i>{{ $statusLabels[$offer->status] ?? ucfirst($offer->status) }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('employer.offers.show', $offer) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">
                        <div class="empty-state py-5">
                            <i class="bi bi-award"></i>
                            <h6 class="fw-700">No offers yet</h6>
                            <p class="text-muted small mb-3">Create an offer from a shortlisted or interviewed candidate's application.</p>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createOfferModal"><i class="bi bi-plus-lg me-1"></i>Create Offer</button>
                        </div>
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

{{-- Create offer modal --}}
<div class="modal fade" id="createOfferModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('employer.offers.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-award me-2 text-primary"></i>Create Offer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Application <span class="text-danger">*</span></label>
                        <select name="application_id" class="form-select @error('application_id') is-invalid @enderror" required>
                            <option value="">Select an application…</option>
                            @foreach($offerableApplications as $app)
                            <option value="{{ $app->id }}" {{ (string) old('application_id') === (string) $app->id ? 'selected' : '' }}>
                                {{ $app->candidate->name ?? 'Candidate' }} — {{ $app->job->title ?? 'Job' }}
                            </option>
                            @endforeach
                        </select>
                        @error('application_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if($offerableApplications->isEmpty())
                        <div class="form-text text-warning"><i class="bi bi-exclamation-triangle me-1"></i>No shortlisted/interviewed applications found. Move candidates forward in the pipeline first.</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Designation <span class="text-danger">*</span></label>
                        <input name="designation" class="form-control @error('designation') is-invalid @enderror" value="{{ old('designation') }}" required placeholder="e.g. Senior Software Engineer">
                        @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Salary <span class="text-danger">*</span></label>
                        <input type="number" name="salary" class="form-control @error('salary') is-invalid @enderror" value="{{ old('salary') }}" min="0" step="0.01" required>
                        @error('salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Currency</label>
                        <input name="salary_currency" class="form-control" value="{{ old('salary_currency', 'INR') }}" maxlength="10">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Salary Period</label>
                        <select name="salary_period" class="form-select">
                            <option value="yearly" {{ old('salary_period', 'yearly') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                            <option value="monthly" {{ old('salary_period') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Joining Date</label>
                        <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date') }}">
                        @error('joining_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Employment Type</label>
                        <input name="employment_type" class="form-control" value="{{ old('employment_type') }}" maxlength="50" placeholder="e.g. Full-time">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Offer Expires</label>
                        <input type="date" name="expires_at" class="form-control" value="{{ old('expires_at') }}">
                        @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Terms &amp; Conditions</label>
                        <textarea name="terms" class="form-control" rows="3" placeholder="Additional terms shown to the candidate…">{{ old('terms') }}</textarea>
                        @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary"><i class="bi bi-file-earmark-plus me-1"></i>Create Draft Offer</button>
            </div>
        </form>
    </div>
</div>
@endsection
