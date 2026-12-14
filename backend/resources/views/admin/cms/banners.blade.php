@extends('layouts.dashboard')
@section('title', 'Banners')
@section('page_title', 'Banners')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.cms.banners.index') }}">CMS</a></li>
<li class="breadcrumb-item active">Banners</li>
@endsection

@php
    $placements = [
        'web_hero'     => 'Web Hero',
        'web_sidebar'  => 'Web Sidebar',
        'app_home'     => 'App Home',
        'app_category' => 'App Category',
    ];
@endphp

@section('content')
<div class="row g-4">
    {{-- Create form --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold">Add Banner</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.cms.banners.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required maxlength="150" value="{{ old('title') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Placement <span class="text-danger">*</span></label>
                        <select name="placement" class="form-select" required>
                            <option value="">Select placement…</option>
                            @foreach($placements as $val => $label)
                                <option value="{{ $val }}" {{ old('placement') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Image <span class="text-danger">*</span></label>
                        <input type="file" name="image" class="form-control" accept="image/*" required>
                        <div class="form-text">Max 4 MB. JPG, PNG, WebP, GIF.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Link URL</label>
                        <input type="url" name="link_url" class="form-control" maxlength="500" placeholder="https://…" value="{{ old('link_url') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}">
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Add Banner</button>
                </form>
            </div>
        </div>
    </div>

    {{-- List --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold">All Banners</h6>
                <span class="badge bg-primary-subtle text-primary border">{{ $banners->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Title</th>
                            <th>Placement</th>
                            <th>Link</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th>Schedule</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($banners as $banner)
                        <tr>
                            <td>
                                @if($banner->image)
                                    <img src="{{ asset('storage/'.$banner->image) }}" alt="{{ $banner->title }}"
                                         class="rounded border" style="width:90px;height:45px;object-fit:cover">
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $banner->title }}</div>
                                @if($banner->subtitle)<div class="text-muted small">{{ $banner->subtitle }}</div>@endif
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $placements[$banner->placement] ?? $banner->placement }}</span></td>
                            <td>
                                @if($banner->link_url)
                                    <a href="{{ $banner->link_url }}" target="_blank" rel="noopener" class="small text-truncate d-inline-block" style="max-width:160px">{{ $banner->link_url }}</a>
                                @else<span class="text-muted small">—</span>@endif
                            </td>
                            <td>{{ $banner->sort_order }}</td>
                            <td>
                                <span class="badge {{ $banner->is_active ? 'bg-success-subtle text-success border' : 'bg-secondary-subtle text-secondary border' }}">
                                    {{ $banner->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="small text-muted">
                                @if($banner->starts_at || $banner->ends_at)
                                    {{ $banner->starts_at?->format('d M y') ?? '…' }} → {{ $banner->ends_at?->format('d M y') ?? '…' }}
                                @else — @endif
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                        data-bs-target="#bannerModal{{ $banner->id }}" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.cms.banners.destroy', $banner) }}" class="d-inline"
                                      onsubmit="return confirm('Delete this banner? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        {{-- Edit modal --}}
                        <div class="modal fade" id="bannerModal{{ $banner->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.cms.banners.update', $banner) }}" enctype="multipart/form-data">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Banner — {{ $banner->title }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Title <span class="text-danger">*</span></label>
                                                    <input type="text" name="title" class="form-control" required maxlength="150"
                                                           value="{{ old('title', $banner->title) }}">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Sort Order</label>
                                                    <input type="number" name="sort_order" class="form-control"
                                                           value="{{ old('sort_order', $banner->sort_order) }}">
                                                </div>
                                                <div class="col-md-3 d-flex align-items-end">
                                                    <div class="form-check form-switch w-100">
                                                        <input type="hidden" name="is_active" value="0">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active{{ $banner->id }}"
                                                               {{ old('is_active', $banner->is_active) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="active{{ $banner->id }}">Active</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-8">
                                                    <label class="form-label">Link URL</label>
                                                    <input type="url" name="link_url" class="form-control" maxlength="500"
                                                           placeholder="https://…" value="{{ old('link_url', $banner->link_url) }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Replace Image</label>
                                                    <input type="file" name="image" class="form-control" accept="image/*">
                                                    <div class="form-text">Leave empty to keep current.</div>
                                                </div>
                                                <div class="col-12">
                                                    @if($banner->image)
                                                        <img src="{{ asset('storage/'.$banner->image) }}" class="img-thumbnail" style="max-height:120px" alt="">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-image fs-1 d-block mb-2"></i>
                                No banners yet. Create your first banner using the form.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
