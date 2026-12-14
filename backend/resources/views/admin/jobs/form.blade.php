@extends('layouts.dashboard')
@section('title', $job->exists ? 'Edit Job' : 'Post Job')
@section('page_title', $job->exists ? 'Edit Job' : 'Post Job')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.jobs.index') }}">Jobs</a></li>
    <li class="breadcrumb-item active">{{ $job->exists ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">{{ $job->exists ? 'Edit Job' : 'Post a Job' }}</h4>
        <p class="text-muted mb-0">{{ $job->exists ? 'Update job details' : 'Create a new job posting' }}</p>
    </div>
    <a href="{{ route('admin.jobs.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form method="POST" action="{{ $job->exists ? route('admin.jobs.update', $job) : route('admin.jobs.store') }}">
    @csrf
    @if($job->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title mb-3">Job Details</h6>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Job Title <span class="text-danger">*</span></label>
                        <input name="title" class="form-control" value="{{ old('title', $job->title) }}" required maxlength="200">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Vacancies <span class="text-danger">*</span></label>
                        <input type="number" name="vacancies" class="form-control" value="{{ old('vacancies', $job->vacancies ?? 1) }}" min="1" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="10" required placeholder="Job description, responsibilities, requirements...">{{ old('description', $job->description) }}</textarea>
                    </div>
                </div>
            </div></div>

            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title mb-3">Classification</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Company <span class="text-danger">*</span></label>
                        @if($job->exists)
                            <input class="form-control" value="{{ $job->company?->name ?? '-' }}" disabled>
                            <div class="form-text">Company cannot be changed after creation.</div>
                        @else
                            <select name="company_id" class="form-select" required>
                                <option value="">Select company</option>
                                @foreach($companies as $company)
                                <option value="{{ $company->id }}" {{ old('company_id') == $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Category <span class="text-danger">*</span></label>
                        <select name="job_category_id" class="form-select" required>
                            <option value="">Select category</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('job_category_id', $job->job_category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Job Type <span class="text-danger">*</span></label>
                        <select name="job_type_id" class="form-select" required>
                            <option value="">Select type</option>
                            @foreach($jobTypes as $type)
                            <option value="{{ $type->id }}" {{ old('job_type_id', $job->job_type_id) == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Work Mode</label>
                        <select name="work_mode_id" class="form-select">
                            <option value="">Select work mode</option>
                            @foreach($workModes as $mode)
                            <option value="{{ $mode->id }}" {{ old('work_mode_id', $job->work_mode_id) == $mode->id ? 'selected' : '' }}>{{ $mode->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Location</label>
                        <input name="location_text" class="form-control" value="{{ old('location_text', $job->location_text) }}" placeholder="e.g. Mumbai, India or 'Remote'">
                    </div>
                </div>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title mb-3">Status</h6>
                <label class="form-label">Status <span class="text-danger">*</span></label>
                <select name="status" class="form-select" required>
                    @if(!$job->exists)
                        @foreach(['draft','pending','active'] as $s)
                        <option value="{{ $s }}" {{ old('status', 'pending') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    @else
                        @foreach(['draft','pending','active','paused','closed','expired'] as $s)
                        <option value="{{ $s }}" {{ old('status', $job->status) === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    @endif
                </select>
                <div class="form-text">
                    @if(!$job->exists) Setting status to "active" approves and publishes the job immediately.@else Current status determines visibility.@endif
                </div>
            </div></div>

            <div class="card"><div class="card-body">
                <button class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>{{ $job->exists ? 'Save Changes' : 'Create Job' }}</button>
                <a href="{{ route('admin.jobs.index') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                @if($job->exists)
                <a href="{{ route('admin.jobs.show', $job) }}" class="btn btn-link w-100 mt-1">View job</a>
                @endif
            </div></div>
        </div>
    </div>
</form>
@endsection
