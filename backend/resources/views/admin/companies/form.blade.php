@extends('layouts.dashboard')
@section('title', $company->exists ? 'Edit Company' : 'Add Company')
@section('page_title', $company->exists ? 'Edit Company' : 'Add Company')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.companies.index') }}">Companies</a></li>
    <li class="breadcrumb-item active">{{ $company->exists ? 'Edit' : 'Add' }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">{{ $company->exists ? 'Edit Company' : 'Add Company' }}</h4>
        <p class="text-muted mb-0">{{ $company->exists ? 'Update company details' : 'Create a new company profile' }}</p>
    </div>
    <a href="{{ route('admin.companies.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="card"><div class="card-body">
    <form method="POST" action="{{ $company->exists ? route('admin.companies.update', $company) : route('admin.companies.store') }}">
        @csrf
        @if($company->exists) @method('PUT') @endif

        <h6 class="mb-3">Basic Information</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Company Name <span class="text-danger">*</span></label>
                <input name="name" class="form-control" value="{{ old('name', $company->name) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Industry</label>
                <select name="industry_id" class="form-select">
                    <option value="">Select industry</option>
                    @foreach($industries as $industry)
                    <option value="{{ $industry->id }}" {{ old('industry_id', $company->industry_id) == $industry->id ? 'selected' : '' }}>{{ $industry->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="5" placeholder="About the company...">{{ old('description', $company->description) }}</textarea>
            </div>
        </div>

        <h6 class="mb-3">Contact & Location</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Website</label>
                <input type="url" name="website" class="form-control" value="{{ old('website', $company->website) }}" placeholder="https://">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $company->email) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input name="phone" class="form-control" value="{{ old('phone', $company->phone) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Headquarters</label>
                <input name="headquarters" class="form-control" value="{{ old('headquarters', $company->headquarters) }}" placeholder="City, Country">
            </div>
        </div>

        <h6 class="mb-3">Company Details</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Company Size</label>
                <input name="company_size" class="form-control" value="{{ old('company_size', $company->company_size) }}" placeholder="e.g. 11-50">
            </div>
            <div class="col-md-6">
                <label class="form-label">Established Year</label>
                <input type="number" name="established_year" class="form-control" value="{{ old('established_year', $company->established_year) }}" min="1900" max="{{ date('Y') }}">
            </div>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ $company->exists ? 'Save Changes' : 'Create Company' }}</button>
            <a href="{{ route('admin.companies.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div></div>
@endsection
