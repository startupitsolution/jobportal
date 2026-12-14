@extends('layouts.dashboard')
@section('title', $page->exists ? 'Edit Page' : 'Create Page')
@section('page_title', $page->exists ? 'Edit Page' : 'Create Page')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.cms.pages.index') }}">Pages</a></li>
<li class="breadcrumb-item active">{{ $page->exists ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold">{{ $page->exists ? 'Edit: '.$page->title : 'New Page' }}</h6>
                @if($page->exists)
                    <code class="small text-muted">/{{ $page->slug }}</code>
                @endif
            </div>
            <div class="card-body">
                <form method="POST"
                      action="{{ $page->exists ? route('admin.cms.pages.update', $page) : route('admin.cms.pages.store') }}">
                    @csrf
                    @if($page->exists) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required maxlength="200"
                                   value="{{ old('title', $page->title) }}"
                                   {{ $page->exists ? '' : '' }}>
                            <div class="form-text">The slug is generated automatically from the title.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Visibility</label>
                            <div class="form-check form-switch mt-2">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive"
                                       {{ old('is_active', $page->exists ? $page->is_active : true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="isActive">Active (visible on site)</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="form-label">Content <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control font-monospace" rows="14" required>{{ old('content', $page->content) }}</textarea>
                        <div class="form-text">HTML is allowed — content is rendered as-is on the public page.</div>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold mb-3">SEO</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Meta Title</label>
                            <input type="text" name="meta_title" class="form-control" maxlength="200"
                                   value="{{ old('meta_title', $page->meta_title) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Meta Description</label>
                            <textarea name="meta_description" class="form-control" rows="2" maxlength="300">{{ old('meta_description', $page->meta_description) }}</textarea>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input type="hidden" name="show_in_footer" value="0">
                                <input class="form-check-input" type="checkbox" name="show_in_footer" value="1" id="showFooter"
                                       {{ old('show_in_footer', $page->show_in_footer) ? 'checked' : '' }}>
                                <label class="form-check-label" for="showFooter">Show in footer</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input type="hidden" name="show_in_header" value="0">
                                <input class="form-check-input" type="checkbox" name="show_in_header" value="1" id="showHeader"
                                       {{ old('show_in_header', $page->show_in_header ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label" for="showHeader">Show in header menu</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi {{ $page->exists ? 'bi-check-lg' : 'bi-plus-lg' }} me-1"></i>
                            {{ $page->exists ? 'Update Page' : 'Create Page' }}
                        </button>
                        <a href="{{ route('admin.cms.pages.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        @if($page->exists && $page->is_active)
                            <a href="{{ route('page.show', $page->slug) }}" target="_blank" class="btn btn-outline-primary ms-auto">
                                <i class="bi bi-box-arrow-up-right me-1"></i>View on site
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
