@extends('layouts.dashboard')
@section('title', 'Mobile App Management')
@section('page_title', 'Mobile App Management')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Mobile App</li>
@endsection

@section('content')
<div class="mb-4">
    <h4 class="mb-1">Mobile App Management</h4>
    <p class="text-muted mb-0">Navigation items, app versions and onboarding screens for the Android/iOS apps.</p>
</div>

<div class="row g-4">
    {{-- Navigation items --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-signpost-split me-2"></i>App Navigation</h6></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Item</th><th>Role</th><th>Route</th><th>Order</th><th style="width:80px">Active</th></tr>
                    </thead>
                    <tbody>
                        @forelse($navItems as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold"><i class="bi {{ $item->icon ?? 'bi-dot' }} me-1"></i>{{ $item->label }}</div>
                                <div class="text-muted xsmall"><code>{{ $item->key }}</code></div>
                            </td>
                            <td><span class="badge badge-soft-info text-capitalize">{{ $item->role }}</span></td>
                            <td class="small text-muted">{{ $item->route ?? '—' }}</td>
                            <td class="small">{{ $item->sort_order }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.app.nav.toggle', $item) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $item->is_enabled ? 'btn-success-soft' : 'btn-outline-secondary' }}" title="{{ $item->is_enabled ? 'Disable' : 'Enable' }}">
                                        <i class="bi {{ $item->is_enabled ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5"><div class="empty-state py-4"><i class="bi bi-signpost"></i><div>No navigation items configured.</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- App versions --}}
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-phone me-2"></i>App Versions</h6></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Platform</th><th>Version</th><th>Min Supported</th><th>Force</th><th>Notes</th></tr>
                    </thead>
                    <tbody>
                        @forelse($versions as $v)
                        <tr>
                            <td><span class="badge badge-soft-primary text-capitalize">{{ $v->platform }}</span></td>
                            <td class="fw-semibold">{{ $v->version }} <span class="text-muted xsmall">(build {{ $v->build_number ?? '—' }})</span></td>
                            <td class="small">{{ $v->min_supported_version ?? '—' }}</td>
                            <td>@if($v->force_update)<span class="badge badge-soft-danger">Yes</span>@else<span class="text-muted small">No</span>@endif</td>
                            <td class="small text-muted">{{ \Illuminate\Support\Str::limit($v->release_notes, 50) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5"><div class="empty-state py-4"><i class="bi bi-phone"></i><div>No app versions registered.</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h6 class="mb-0">Register Version</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.app.versions.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Platform <span class="text-danger">*</span></label>
                        <select name="platform" class="form-select form-select-sm" required>
                            <option value="android">Android</option>
                            <option value="ios">iOS</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Version <span class="text-danger">*</span></label>
                        <input type="text" name="version" class="form-control form-control-sm" maxlength="20" placeholder="1.2.0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Min Supported</label>
                        <input type="text" name="min_supported_version" class="form-control form-control-sm" maxlength="20" placeholder="1.0.0">
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-1">Release Notes</label>
                        <textarea name="release_notes" class="form-control form-control-sm" rows="2" maxlength="2000" placeholder="What's new in this version…"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="force_update" value="1" id="forceUpdate">
                            <label class="form-check-label small" for="forceUpdate">Force update for users below min supported version</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Version</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Onboarding screens --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-easel me-2"></i>Onboarding Screens</h6></div>
            <div class="row g-0">
                <div class="col-lg-5 border-end">
                    <div class="card-body">
                        <h6 class="small text-muted text-uppercase mb-3">Add Screen</h6>
                        <form method="POST" action="{{ route('admin.app.onboarding.store') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small mb-1">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control form-control-sm" maxlength="150" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small mb-1">Description</label>
                                <textarea name="description" class="form-control form-control-sm" rows="2" maxlength="500"></textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small mb-1">Image</label>
                                <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                                <div class="form-text xsmall">Shown overlaid on the screen. Leave empty for icon fallback.</div>
                            </div>
                            <div class="mb-3" style="max-width:140px">
                                <label class="form-label small mb-1">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control form-control-sm" value="0">
                            </div>
                            <button class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Screen</button>
                        </form>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr><th>Screen</th><th>Order</th><th>Status</th><th style="width:150px">Actions</th></tr>
                            </thead>
                            <tbody>
                                @forelse($onboarding as $screen)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if($screen->image)
                                                <img src="{{ str_starts_with($screen->image, 'http') ? $screen->image : asset('storage/' . $screen->image) }}" alt="" class="rounded" style="width:44px;height:44px;object-fit:cover">
                                            @endif
                                            <div>
                                                <div class="fw-semibold">{{ $screen->title }}</div>
                                                <div class="text-muted xsmall">{{ \Illuminate\Support\Str::limit($screen->description, 70) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small">{{ $screen->sort_order }}</td>
                                    <td>
                                        <span class="badge {{ $screen->is_active ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ $screen->is_active ? 'Active' : 'Hidden' }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-screen-{{ $screen->id }}" title="Edit"><i class="bi bi-pencil"></i></button>
                                            <form method="POST" action="{{ route('admin.app.onboarding.destroy', $screen) }}" onsubmit="return confirm('Delete this onboarding screen?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <tr class="collapse" id="edit-screen-{{ $screen->id }}">
                                    <td colspan="4" class="bg-light">
                                        <form method="POST" action="{{ route('admin.app.onboarding.update', $screen) }}" enctype="multipart/form-data" class="row g-2 p-2 align-items-end">
                                            @csrf @method('PUT')
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">Title</label>
                                                <input type="text" name="title" class="form-control form-control-sm" maxlength="150" value="{{ $screen->title }}" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small mb-1">Description</label>
                                                <input type="text" name="description" class="form-control form-control-sm" maxlength="500" value="{{ $screen->description }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">Replace Image</label>
                                                <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                                            </div>
                                            <div class="col-md-1">
                                                <label class="form-label small mb-1">Order</label>
                                                <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $screen->sort_order }}">
                                            </div>
                                            <div class="col-md-1">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="is_active" id="screen-active-{{ $screen->id }}" value="1" {{ $screen->is_active ? 'checked' : '' }}>
                                                    <label class="form-check-label small" for="screen-active-{{ $screen->id }}">Active</label>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Save</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="4"><div class="empty-state py-4"><i class="bi bi-easel"></i><div>No onboarding screens yet.</div></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
