@extends('layouts.dashboard')
@section('title', 'Company Verification')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Company Verification')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.company.show') }}">Company Profile</a></li>
    <li class="breadcrumb-item active">Verification</li>
@endsection

@php
    $verification = $company->verification;
    $status = $company->verification_status ?? $verification?->status ?? 'unverified';
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Company Verification</h4>
        <p class="text-muted mb-0">Verify your company to build trust with candidates.</p>
    </div>
    <span class="status-badge status-{{ $status }} fs-6"><i class="bi bi-patch-check"></i> {{ str_replace('_',' ',$status) }}</span>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        {{-- Current status --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Verification Status</h6>
            @if($status === 'verified')
                <div class="alert alert-success mb-3"><i class="bi bi-patch-check-fill me-2"></i>Your company is verified. The verified badge is shown on your profile and job listings.</div>
            @elseif($status === 'pending')
                <div class="alert alert-warning mb-3"><i class="bi bi-clock me-2"></i>Your verification request is pending review. We'll notify you once it's processed.</div>
            @elseif($status === 'rejected')
                <div class="alert alert-danger mb-3"><i class="bi bi-x-circle me-2"></i>Your verification was rejected{{ $company->rejection_reason ? ': '.$company->rejection_reason : '.' }} Please resubmit with correct documents.</div>
            @else
                <div class="alert alert-info mb-3"><i class="bi bi-info-circle me-2"></i>Submit your business registration documents to get verified.</div>
            @endif

            @if($verification)
            <div class="row g-3">
                @if($verification->registration_number)
                <div class="col-md-6"><div class="info-label">Registration Number</div><div class="info-value">{{ $verification->registration_number }}</div></div>
                @endif
                @if($verification->tax_id)
                <div class="col-md-6"><div class="info-label">Tax ID</div><div class="info-value">{{ $verification->tax_id }}</div></div>
                @endif
                @if($verification->submitted_at ?? $verification->created_at)
                <div class="col-md-6"><div class="info-label">Submitted</div><div class="info-value">{{ ($verification->submitted_at ?? $verification->created_at)->format('d M Y') }}</div></div>
                @endif
                @if($verification->reviewed_at)
                <div class="col-md-6"><div class="info-label">Reviewed</div><div class="info-value">{{ $verification->reviewed_at->format('d M Y') }}</div></div>
                @endif
            </div>
            @endif
            @if($verification?->notes)
            <div class="mt-3 p-3 bg-light rounded small"><strong>Reviewer notes:</strong> {{ $verification->notes }}</div>
            @endif
        </div></div>

        {{-- Submit / resubmit form --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">{{ $verification ? 'Resubmit Verification' : 'Submit for Verification' }}</h6>
            @if($status === 'verified')
                <p class="text-muted small mb-0">Your company is already verified. No further action needed.</p>
            @else
            <form method="POST" action="{{ route('employer.company.verification.submit') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Registration Number <span class="text-danger">*</span></label>
                        <input type="text" name="registration_number" class="form-control" maxlength="50"
                               value="{{ old('registration_number', $company->registration_number ?? $verification?->registration_number) }}" required>
                        @error('registration_number')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">GST Number</label>
                        <input type="text" name="gst_number" class="form-control" maxlength="30"
                               value="{{ old('gst_number', $company->gst_number) }}">
                        @error('gst_number')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Document Type <span class="text-danger">*</span></label>
                        <select name="document_type" class="form-select" required>
                            <option value="">Select type</option>
                            <option value="registration" {{ old('document_type') === 'registration' ? 'selected' : '' }}>Business Registration</option>
                            <option value="gst" {{ old('document_type') === 'gst' ? 'selected' : '' }}>GST Certificate</option>
                            <option value="id_proof" {{ old('document_type') === 'id_proof' ? 'selected' : '' }}>ID Proof</option>
                            <option value="other" {{ old('document_type') === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('document_type')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Document <span class="text-danger">*</span></label>
                        <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">PDF, JPG or PNG, max 5 MB.</div>
                        @error('document')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>{{ $status === 'rejected' ? 'Resubmit' : 'Submit' }} for Verification</button>
                        <a href="{{ route('employer.company.show') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
                    </div>
                </div>
            </form>
            @endif
        </div></div>
    </div>

    <div class="col-lg-5">
        {{-- Uploaded documents --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Uploaded Documents</h6>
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
            <div class="empty-state py-3"><i class="bi bi-folder2-open"></i><p class="small mb-0">No documents uploaded yet.</p></div>
            @endforelse
        </div></div>

        {{-- Why verify --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">Why verify?</h6>
            <ul class="list-unstyled small text-muted mb-0">
                <li class="mb-2"><i class="bi bi-patch-check text-primary me-2"></i>Verified badge on your company profile and jobs</li>
                <li class="mb-2"><i class="bi bi-shield-check text-primary me-2"></i>Build trust with candidates</li>
                <li class="mb-2"><i class="bi bi-graph-up text-primary me-2"></i>Higher visibility in candidate search</li>
                <li><i class="bi bi-clock text-primary me-2"></i>Review usually takes 1–2 business days</li>
            </ul>
        </div></div>
    </div>
</div>
@endsection
