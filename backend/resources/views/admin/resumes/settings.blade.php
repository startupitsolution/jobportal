@extends('layouts.dashboard')
@section('title', 'Resume Builder Settings')
@section('page_title', 'Resume Builder Settings')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.resume-templates.index') }}">Resume Templates</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@php
    $resumeBuilderEnabled = \App\Models\FeatureFlag::where('key', 'resume_builder')->first()?->is_enabled;
    $maxUploadMb = \App\Models\Setting::get('max_resume_upload_mb', '5');
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Resume Builder Settings</h4>
        <p class="text-muted mb-0">Overview of resume builder configuration.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.resume-templates.index') }}" class="btn btn-outline-primary"><i class="bi bi-palette me-1"></i>Manage Templates</a>
        <a href="{{ route('admin.resumes.index') }}" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-person me-1"></i>All Resumes</a>
    </div>
</div>

<div class="alert alert-info d-flex align-items-center" role="alert">
    <i class="bi bi-info-circle me-2"></i>
    <div>
        Resume builder behaviour is controlled by feature flags and system settings.
        Manage them under <a href="{{ route('admin.feature-flags.index') }}">Feature Flags</a> and
        <a href="{{ route('admin.settings.index') }}">System Settings</a>.
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0">Feature Status</h6></div>
            <div class="card-body">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        <tr>
                            <td>Resume Builder</td>
                            <td class="text-end">
                                <span class="badge {{ $resumeBuilderEnabled ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $resumeBuilderEnabled ? 'Enabled' : 'Disabled' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td>Max resume upload size</td>
                            <td class="text-end fw-semibold">{{ $maxUploadMb }} MB</td>
                        </tr>
                    </tbody>
                </table>
                <div class="mt-3">
                    <a href="{{ route('admin.feature-flags.index') }}" class="btn btn-sm btn-outline-primary">Manage Feature Flags</a>
                    <a href="{{ route('admin.settings.index') }}" class="btn btn-sm btn-outline-secondary">System Settings</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0">How it works</h6></div>
            <div class="card-body">
                <ul class="mb-0 ps-3">
                    <li class="mb-2">Candidates pick a template from <strong>{{ \App\Models\ResumeTemplate::where('is_active', true)->count() }}</strong> active templates in the resume builder.</li>
                    <li class="mb-2">Templates marked <strong>Premium</strong> require a subscription with the "All Resume Templates" entitlement.</li>
                    <li class="mb-2">Each resume stores structured content (personal info, experience, education, skills) rendered by the template layout.</li>
                    <li>Templates are managed on the <a href="{{ route('admin.resume-templates.index') }}">Resume Templates</a> page — you can enable/disable, reorder and edit them there.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
