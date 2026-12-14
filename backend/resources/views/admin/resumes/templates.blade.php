@extends('layouts.dashboard')
@section('title', 'Resume Templates')
@section('page_title', 'Resume Templates')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.resume-templates.index') }}">Resume Templates</a></li>
    <li class="breadcrumb-item active">Manage</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Resume Templates</h4>
        <p class="text-muted mb-0">Manage templates available in the candidate resume builder.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTemplateModal">
        <i class="bi bi-plus me-1"></i>Add Template
    </button>
</div>

<div class="row g-4">
    @forelse($templates as $tpl)
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 {{ !$tpl->is_active ? 'opacity-50' : '' }}">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <h6 class="mb-0">{{ $tpl->name }}</h6>
                        <div class="text-muted small">{{ $tpl->slug }}</div>
                    </div>
                    <div class="d-flex gap-1">
                        @if($tpl->is_premium)<span class="badge bg-warning-subtle text-warning">Premium</span>@endif
                        @if($tpl->is_ats_friendly)<span class="badge bg-info-subtle text-info">ATS</span>@endif
                        <span class="badge {{ $tpl->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $tpl->is_active ? 'Active' : 'Disabled' }}</span>
                    </div>
                </div>
                @if($tpl->preview_image || $tpl->thumbnail ?? null)
                    <img src="{{ asset('storage/'.($tpl->preview_image ?? $tpl->thumbnail)) }}" class="img-fluid rounded mb-2" style="max-height:140px;object-fit:cover;width:100%" alt="">
                @endif
                <p class="text-muted small mb-1">{{ $tpl->description ?: 'No description.' }}</p>
                <div class="text-muted xsmall mb-3">
                    {{ $tpl->category ?? 'general' }} · Sort: {{ $tpl->sort_order ?? 0 }} ·
                    {{ $tpl->resumes_count ?? 0 }} resume(s)
                </div>
                <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-primary" title="Edit"
                        data-bs-toggle="modal" data-bs-target="#editTemplateModal"
                        data-action="{{ route('admin.resume-templates.update', $tpl) }}"
                        data-name="{{ $tpl->name }}"
                        data-description="{{ $tpl->description }}"
                        data-category="{{ $tpl->category }}"
                        data-sort="{{ $tpl->sort_order }}"
                        data-premium="{{ $tpl->is_premium ? 1 : 0 }}"
                        data-ats="{{ $tpl->is_ats_friendly ? 1 : 0 }}">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <form method="POST" action="{{ route('admin.resume-templates.toggle', $tpl) }}">@csrf
                        <button class="btn btn-sm {{ $tpl->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $tpl->is_active ? 'Disable' : 'Enable' }}">
                            <i class="bi {{ $tpl->is_active ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.resume-templates.destroy', $tpl) }}" onsubmit="return confirm('Delete template &quot;{{ addslashes($tpl->name) }}&quot;? This cannot be undone.')">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="card"><div class="card-body text-center py-5">
        <i class="bi bi-palette display-4 text-muted d-block mb-2"></i>
        <h5>No templates yet</h5>
        <p class="text-muted">Add your first resume template to get started.</p>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createTemplateModal"><i class="bi bi-plus me-1"></i>Add Template</button>
    </div></div></div>
    @endforelse
</div>

{{-- Create modal --}}
<div class="modal fade" id="createTemplateModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.resume-templates.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Resume Template</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Name <span class="text-danger">*</span></label>
                    <input name="name" class="form-control" value="{{ old('name') }}" required maxlength="100" placeholder="e.g. Modern Pro">
                    @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" maxlength="500">{{ old('description') }}</textarea>
                    @error('description')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <input name="category" class="form-control" value="{{ old('category', 'general') }}" maxlength="50">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}" min="0">
                    </div>
                    <div class="col-md-6 form-check ms-2">
                        <input type="checkbox" name="is_premium" value="1" class="form-check-input" id="createPremium" {{ old('is_premium') ? 'checked' : '' }}>
                        <label class="form-check-label" for="createPremium">Premium template</label>
                    </div>
                    <div class="col-md-6 form-check ms-2">
                        <input type="checkbox" name="is_ats_friendly" value="1" class="form-check-input" id="createAts" {{ old('is_ats_friendly', true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="createAts">ATS friendly</label>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Thumbnail image</label>
                        <input type="file" name="thumbnail" class="form-control" accept="image/*">
                        <div class="form-text">PNG/JPG up to 1MB. Shown as the template preview.</div>
                        @error('thumbnail')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary"><i class="bi bi-plus me-1"></i>Create Template</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit modal (populated via JS) --}}
<div class="modal fade" id="editTemplateModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="editTemplateForm" enctype="multipart/form-data" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">Edit Template</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Name <span class="text-danger">*</span></label>
                    <input name="name" id="editName" class="form-control" required maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="editDescription" class="form-control" rows="2" maxlength="500"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <input name="category" id="editCategory" class="form-control" maxlength="50">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" id="editSort" class="form-control" min="0">
                    </div>
                    <div class="col-md-6 form-check ms-2">
                        <input type="checkbox" name="is_premium" value="1" class="form-check-input" id="editPremium">
                        <label class="form-check-label" for="editPremium">Premium template</label>
                    </div>
                    <div class="col-md-6 form-check ms-2">
                        <input type="checkbox" name="is_ats_friendly" value="1" class="form-check-input" id="editAts">
                        <label class="form-check-label" for="editAts">ATS friendly</label>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Replace thumbnail</label>
                        <input type="file" name="thumbnail" class="form-control" accept="image/*">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('editTemplateModal');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            document.getElementById('editTemplateForm').action = btn.dataset.action;
            document.getElementById('editName').value = btn.dataset.name || '';
            document.getElementById('editDescription').value = btn.dataset.description || '';
            document.getElementById('editCategory').value = btn.dataset.category || 'general';
            document.getElementById('editSort').value = btn.dataset.sort || '0';
            document.getElementById('editPremium').checked = btn.dataset.premium === '1';
            document.getElementById('editAts').checked = btn.dataset.ats === '1';
        });
    }
});
</script>
@endpush
