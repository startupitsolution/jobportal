@extends('layouts.dashboard')
@section('title', 'Setup Required')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Setup Required')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item active">Setup Required</li>
@endsection

@push('styles')
<style>
    .setup-steps .step-num {
        width: 34px; height: 34px; border-radius: 50%;
        background: var(--gradient); color: #fff;
        display: inline-flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: .85rem; flex-shrink: 0;
    }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-center mt-4">
    <div class="card border-0 shadow-sm" style="max-width:640px;width:100%">
        <div class="card-body text-center py-5 px-4">
            <div class="empty-state" style="padding-top:0">
                <div class="mx-auto mb-4" style="width:96px;height:96px;border-radius:28px;background:var(--gradient-soft);display:flex;align-items:center;justify-content:center">
                    <i class="bi bi-building-add" style="font-size:3rem;color:var(--primary)"></i>
                </div>
                <h4 class="fw-800 mb-2">Let's set up your company</h4>
                <p class="text-muted mb-4" style="max-width:460px;margin-left:auto;margin-right:auto">
                    Your employer account isn't linked to a company profile yet. Create or
                    complete your company profile to start posting jobs and hiring talent.
                </p>

                <div class="text-start setup-steps mx-auto mb-4" style="max-width:420px">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="step-num">1</span>
                        <div><div class="fw-semibold">Create your company profile</div><div class="text-muted small">Name, industry, size and contact details</div></div>
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="step-num">2</span>
                        <div><div class="fw-semibold">Verify your business</div><div class="text-muted small">Upload registration documents to earn the verified badge</div></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="step-num">3</span>
                        <div><div class="fw-semibold">Post your first job</div><div class="text-muted small">Reach thousands of active candidates</div></div>
                    </div>
                </div>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a href="{{ route('employer.company.edit') }}" class="btn btn-primary btn-lg"><i class="bi bi-plus-lg me-1"></i>Set Up Company Profile</a>
                    <a href="{{ route('contact') }}" class="btn btn-outline-secondary"><i class="bi bi-headset me-1"></i>Need help? Contact support</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
