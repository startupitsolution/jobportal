@extends('layouts.dashboard')
@section('title', $plan->exists ? 'Edit Plan' : 'New Plan')
@section('page_title', $plan->exists ? 'Edit Plan' : 'New Plan')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.plans.index') }}">Subscription Plans</a></li>
    <li class="breadcrumb-item active">{{ $plan->exists ? 'Edit ' . $plan->name : 'New Plan' }}</li>
@endsection

@php
    $isEdit = $plan->exists;
    $oldFeatures = old('features');
    if ($oldFeatures === null && $isEdit) {
        $oldFeatures = $plan->features->map(fn ($f) => [
            'key' => $f->feature_key,
            'label' => $f->label,
            'value' => $f->value,
            'limit_value' => $f->limit_value,
        ])->values()->all();
    }
    $oldFeatures = $oldFeatures ?? [];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">{{ $isEdit ? 'Edit Plan: ' . $plan->name : 'Create Subscription Plan' }}</h4>
    <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form method="POST" action="{{ $isEdit ? route('admin.plans.update', $plan) : route('admin.plans.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title mb-3">Plan Details</h6>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required maxlength="150" value="{{ old('name', $plan->name) }}" placeholder="e.g. Pro Monthly">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Slug <small class="text-muted">(optional)</small></label>
                        <input type="text" name="slug" class="form-control" maxlength="150" value="{{ old('slug', $plan->slug) }}" placeholder="auto-generated">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Target Audience <span class="text-danger">*</span></label>
                        <select name="target" class="form-select" required>
                            <option value="candidate" {{ old('target', $plan->target) === 'candidate' ? 'selected' : '' }}>Candidate</option>
                            <option value="employer" {{ old('target', $plan->target) === 'employer' ? 'selected' : '' }}>Employer</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Price <span class="text-danger">*</span></label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0" required value="{{ old('price', $plan->price) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Currency</label>
                        <input type="text" name="currency" class="form-control" maxlength="3" value="{{ old('currency', $plan->currency ?? 'INR') }}" placeholder="INR">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Billing Unit <span class="text-danger">*</span></label>
                        <select name="duration_unit" class="form-select" required>
                            @foreach(['day' => 'Day(s)', 'month' => 'Month(s)', 'quarter' => 'Quarter(s)', 'year' => 'Year(s)'] as $unit => $label)
                            <option value="{{ $unit }}" {{ old('duration_unit', $plan->duration_unit) === $unit ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Duration Value <span class="text-danger">*</span></label>
                        <input type="number" name="duration_value" class="form-control" min="1" max="120" required value="{{ old('duration_value', $plan->duration_value ?? 1) }}" placeholder="e.g. 1">
                        <div class="form-text">How many units per billing cycle.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Trial Days</label>
                        <input type="number" name="trial_days" class="form-control" min="0" max="365" value="{{ old('trial_days', $plan->trial_days) }}" placeholder="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" min="0" value="{{ old('sort_order', $plan->sort_order ?? 0) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" maxlength="8000">{{ old('description', $plan->description) }}</textarea>
                    </div>
                </div>
            </div></div>

            {{-- Features editor --}}
            <div class="card"><div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="card-title mb-0">Plan Features</h6>
                        <small class="text-muted">Each feature can carry a display value and an optional numeric limit. Leave limit empty for unlimited.</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addFeature"><i class="bi bi-plus me-1"></i>Add Feature</button>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle" id="featuresTable">
                        <thead>
                            <tr>
                                <th style="width:160px">Key</th>
                                <th>Label</th>
                                <th style="width:160px">Value</th>
                                <th style="width:140px">Limit</th>
                                <th style="width:50px"></th>
                            </tr>
                        </thead>
                        <tbody id="featureRows">
                            @foreach($oldFeatures as $i => $f)
                            @php $f = is_array($f) ? $f : []; @endphp
                            <tr>
                                <td><input type="text" name="features[{{ $i }}][key]" class="form-control form-control-sm" value="{{ $f['key'] ?? $f['feature_key'] ?? '' }}" placeholder="e.g. job_posts"></td>
                                <td><input type="text" name="features[{{ $i }}][label]" class="form-control form-control-sm" value="{{ $f['label'] ?? '' }}" placeholder="e.g. Job posts per month"></td>
                                <td><input type="text" name="features[{{ $i }}][value]" class="form-control form-control-sm" value="{{ $f['value'] ?? '' }}" placeholder="Optional display value"></td>
                                <td><input type="number" name="features[{{ $i }}][limit_value]" class="form-control form-control-sm" min="0" value="{{ $f['limit_value'] ?? '' }}" placeholder="Unlimited"></td>
                                <td><button type="button" class="btn btn-sm btn-outline-danger remove-feature" title="Remove"><i class="bi bi-x"></i></button></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="text-muted small" id="noFeaturesMsg" style="display:none">No features added yet. Click "Add Feature".</div>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title mb-3">Status</h6>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $plan->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Active (visible for purchase)</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured" {{ old('is_featured', $plan->is_featured ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_featured">Featured (highlighted plan)</label>
                </div>
            </div></div>

            <div class="card"><div class="card-body">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Update Plan' : 'Create Plan' }}</button>
                <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
            </div></div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('featureRows');
    const table = document.getElementById('featuresTable');
    const noMsg = document.getElementById('noFeaturesMsg');
    let idx = {{ count($oldFeatures) }};

    function refreshEmpty() {
        const has = tbody.querySelectorAll('tr').length > 0;
        table.style.display = has ? '' : 'none';
        noMsg.style.display = has ? 'none' : '';
    }
    refreshEmpty();

    document.getElementById('addFeature').addEventListener('click', function () {
        const i = idx++;
        const tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input type="text" name="features[' + i + '][key]" class="form-control form-control-sm" placeholder="e.g. job_posts"></td>' +
            '<td><input type="text" name="features[' + i + '][label]" class="form-control form-control-sm" placeholder="e.g. Job posts per month"></td>' +
            '<td><input type="text" name="features[' + i + '][value]" class="form-control form-control-sm" placeholder="Optional display value"></td>' +
            '<td><input type="number" name="features[' + i + '][limit_value]" class="form-control form-control-sm" min="0" placeholder="Unlimited"></td>' +
            '<td><button type="button" class="btn btn-sm btn-outline-danger remove-feature" title="Remove"><i class="bi bi-x"></i></button></td>';
        tbody.appendChild(tr);
        refreshEmpty();
    });

    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-feature');
        if (btn) { btn.closest('tr').remove(); refreshEmpty(); }
    });
});
</script>
@endpush
