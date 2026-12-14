@extends('layouts.dashboard')
@section('title', 'Edit Company')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Edit Company')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.company.show') }}">Company Profile</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Edit Company Profile</h4>
        <p class="text-muted mb-0">Update your brand, details and public information.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employer.company.show') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>View Profile</a>
        <a href="{{ route('employer.company.verification') }}" class="btn btn-outline-primary"><i class="bi bi-patch-check me-1"></i>Verification</a>
    </div>
</div>

{{-- Branding --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-1"><i class="bi bi-image me-2 text-primary"></i>Branding</h6>
    <p class="text-muted small mb-3">Logo and cover image shown on your public company page.</p>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Logo</label>
            <form method="POST" action="{{ route('employer.company.logo') }}" enctype="multipart/form-data" class="d-flex gap-2">
                @csrf
                <input type="file" name="logo" class="form-control" accept="image/*" required>
                <button class="btn btn-outline-primary text-nowrap">Upload</button>
            </form>
            @if($company->logo)<img src="{{ asset('storage/'.$company->logo) }}" class="img-fluid rounded mt-2 border" style="max-height:70px;max-width:200px;object-fit:contain" alt="Company logo">@endif
        </div>
        <div class="col-md-6">
            <label class="form-label">Cover Image</label>
            <form method="POST" action="{{ route('employer.company.cover') }}" enctype="multipart/form-data" class="d-flex gap-2">
                @csrf
                <input type="file" name="cover" class="form-control" accept="image/*" required>
                <button class="btn btn-outline-primary text-nowrap">Upload</button>
            </form>
            @if($company->cover_image)<img src="{{ asset('storage/'.$company->cover_image) }}" class="img-fluid rounded mt-2 border" style="max-height:70px;width:100%;object-fit:cover" alt="Cover image">@endif
        </div>
    </div>
</div></div>

{{-- Details --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-1"><i class="bi bi-building me-2 text-primary"></i>Company Information</h6>
    <p class="text-muted small mb-3">Basic details shown to candidates.</p>
    <form method="POST" action="{{ route('employer.company.update') }}">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Company Name <span class="text-danger">*</span></label>
                <input name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $company->name) }}" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Industry</label>
                <select name="industry_id" class="form-select @error('industry_id') is-invalid @enderror">
                    <option value="">Select industry</option>
                    @foreach($industries as $i)<option value="{{ $i->id }}" {{ (string) old('industry_id', $company->industry_id) === (string) $i->id ? 'selected' : '' }}>{{ $i->name }}</option>@endforeach
                </select>
                @error('industry_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="5" placeholder="Tell candidates about your company…">{{ old('description', $company->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Website</label>
                <input type="url" name="website" class="form-control @error('website') is-invalid @enderror" value="{{ old('website', $company->website) }}" placeholder="https://…">
                @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $company->email) }}">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $company->phone) }}" maxlength="30">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Company Size</label>
                <select name="company_size" class="form-select">
                    <option value="">Select size</option>
                    @foreach(['1-10','11-50','51-200','201-500','501-1000','1000+'] as $s)
                        <option value="{{ $s }}" {{ old('company_size', $company->company_size) === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Established Year</label>
                <input type="number" name="established_year" class="form-control @error('established_year') is-invalid @enderror" value="{{ old('established_year', $company->established_year) }}" min="1900" max="{{ date('Y') }}">
                @error('established_year')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Headquarters</label>
                <input name="headquarters" class="form-control @error('headquarters') is-invalid @enderror" value="{{ old('headquarters', $company->headquarters) }}" maxlength="150" placeholder="City, Country">
                @error('headquarters')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Registration Number</label>
                <input name="registration_number" class="form-control" value="{{ old('registration_number', $company->registration_number) }}" maxlength="50">
            </div>
            <div class="col-md-6">
                <label class="form-label">GST Number</label>
                <input name="gst_number" class="form-control" value="{{ old('gst_number', $company->gst_number) }}" maxlength="30">
            </div>
            <div class="col-12">
                <label class="form-label">Culture &amp; Work Environment</label>
                <textarea name="culture" class="form-control @error('culture') is-invalid @enderror" rows="4" placeholder="Describe your work culture, team values, office life…">{{ old('culture', $company->culture) }}</textarea>
                @error('culture')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label">Benefits &amp; Perks</label>
                <textarea name="benefits" class="form-control @error('benefits') is-invalid @enderror" rows="3" placeholder="One benefit per line, e.g.&#10;Health insurance&#10;Flexible hours&#10;Stock options">{{ old('benefits', is_array($company->benefits) ? implode("\n", $company->benefits) : $company->benefits) }}</textarea>
                <div class="form-text">One per line — shown as chips on your public profile.</div>
                @error('benefits')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label d-block">Social Links</label>
                <div class="row g-2">
                    <div class="col-md-4"><input name="linkedin_url" type="url" class="form-control" placeholder="LinkedIn URL" value="{{ old('linkedin_url', $company->social_links['linkedin'] ?? '') }}"></div>
                    <div class="col-md-4"><input name="facebook_url" type="url" class="form-control" placeholder="Facebook URL" value="{{ old('facebook_url', $company->social_links['facebook'] ?? '') }}"></div>
                    <div class="col-md-4"><input name="twitter_url" type="url" class="form-control" placeholder="X / Twitter URL" value="{{ old('twitter_url', $company->social_links['twitter'] ?? '') }}"></div>
                    <div class="col-md-4"><input name="instagram_url" type="url" class="form-control" placeholder="Instagram URL" value="{{ old('instagram_url', $company->social_links['instagram'] ?? '') }}"></div>
                    <div class="col-md-4"><input name="youtube_url" type="url" class="form-control" placeholder="YouTube URL" value="{{ old('youtube_url', $company->social_links['youtube'] ?? '') }}"></div>
                </div>
            </div>
            <div class="col-12">
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save Changes</button>
                <a href="{{ route('employer.company.show') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
            </div>
        </div>
    </form>
</div></div>

{{-- Gallery --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-1"><i class="bi bi-images me-2 text-primary"></i>Gallery</h6>
    <p class="text-muted small mb-3">Photos of your office, team and culture.</p>
    <form method="POST" action="{{ route('employer.company.gallery.store') }}" enctype="multipart/form-data" class="d-flex gap-2 mb-3 flex-wrap">
        @csrf
        <input type="file" name="image" class="form-control" accept="image/*" required style="max-width:280px">
        <input name="caption" class="form-control" placeholder="Caption" style="max-width:200px">
        <button class="btn btn-outline-primary">Add</button>
    </form>
    @if($company->gallery->count())
    <div class="row g-2">
        @foreach($company->gallery as $img)
        <div class="col-6 col-md-3 position-relative">
            <img src="{{ asset('storage/'.$img->image) }}" class="img-fluid rounded border" alt="{{ $img->caption }}" style="height:120px;width:100%;object-fit:cover">
            @if($img->caption)<div class="xsmall text-muted mt-1">{{ $img->caption }}</div>@endif
            <form method="POST" action="{{ route('employer.company.gallery.destroy', $img) }}" class="position-absolute top-0 end-0 m-1">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger" title="Remove" onclick="return confirm('Remove this image?')"><i class="bi bi-x"></i></button>
            </form>
        </div>
        @endforeach
    </div>
    @else
    <p class="text-muted small mb-0">No gallery images yet.</p>
    @endif
</div></div>

{{-- Verification --}}
<div class="card"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <h6 class="card-title mb-0"><i class="bi bi-patch-check me-2 text-primary"></i>Verification Documents</h6>
        <span class="status-badge status-{{ $company->verification_status }}">{{ ucfirst($company->verification_status) }}</span>
    </div>
    <p class="text-muted small mb-3">Submit business documents to get the verified badge. <a href="{{ route('employer.company.verification') }}">Go to verification page</a>.</p>
    @if($company->verification_status === 'verified')
        <div class="alert alert-success small mb-0"><i class="bi bi-patch-check-fill me-1"></i> Your company is verified.</div>
    @else
    <form method="POST" action="{{ route('employer.company.verification.submit') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Registration Number <span class="text-danger">*</span></label>
                <input name="registration_number" class="form-control @error('registration_number') is-invalid @enderror" value="{{ old('registration_number', $company->registration_number) }}" maxlength="50" required>
                @error('registration_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">GST Number</label>
                <input name="gst_number" class="form-control" value="{{ old('gst_number', $company->gst_number) }}" maxlength="30">
            </div>
            <div class="col-md-6">
                <label class="form-label">Document Type <span class="text-danger">*</span></label>
                <select name="document_type" class="form-select @error('document_type') is-invalid @enderror" required>
                    <option value="">Select type</option>
                    <option value="registration" {{ old('document_type') === 'registration' ? 'selected' : '' }}>Business Registration</option>
                    <option value="gst" {{ old('document_type') === 'gst' ? 'selected' : '' }}>GST Certificate</option>
                    <option value="id_proof" {{ old('document_type') === 'id_proof' ? 'selected' : '' }}>ID Proof</option>
                    <option value="other" {{ old('document_type') === 'other' ? 'selected' : '' }}>Other</option>
                </select>
                @error('document_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Document File <span class="text-danger">*</span></label>
                <input type="file" name="document" class="form-control @error('document') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png" required>
                <div class="form-text">PDF, JPG or PNG, max 5 MB.</div>
                @error('document')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <button class="btn btn-warning"><i class="bi bi-patch-check me-1"></i> Submit for Verification</button>
            </div>
        </div>
    </form>
    @endif
</div></div>
@endsection
