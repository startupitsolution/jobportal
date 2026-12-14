@extends('layouts.dashboard')
@section('title', $blog->exists ? 'Edit Blog' : 'Create Blog')
@section('page_title', $blog->exists ? 'Edit Blog Post' : 'Create Blog Post')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.cms.blogs.index') }}">Blogs</a></li>
<li class="breadcrumb-item active">{{ $blog->exists ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold">{{ $blog->exists ? 'Edit: '.$blog->title : 'New Blog Post' }}</h6>
                @if($blog->exists)
                    <code class="small text-muted">/{{ $blog->slug }}</code>
                @endif
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data"
                      action="{{ $blog->exists ? route('admin.cms.blogs.update', $blog) : route('admin.cms.blogs.store') }}">
                    @csrf
                    @if($blog->exists) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required maxlength="200"
                                   value="{{ old('title', $blog->title) }}">
                            <div class="form-text">Slug is generated automatically from the title.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                @foreach(['draft' => 'Draft', 'published' => 'Published'] as $val => $label)
                                    <option value="{{ $val }}" {{ old('status', $blog->status ?? 'draft') === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Published posts get <code>published_at</code> set automatically.</div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" maxlength="50"
                                   placeholder="e.g. Career, Interview, Resume"
                                   value="{{ old('category', is_object($blog->category ?? null) ? null : ($blog->category ?? '')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cover Image</label>
                            <input type="file" name="cover_image" class="form-control" accept="image/*">
                            <div class="form-text">Max 4 MB. Leave empty to keep current image.</div>
                            @php $cover = $blog->cover_image ?? $blog->featured_image ?? null; @endphp
                            @if($cover)
                                <img src="{{ asset('storage/'.$cover) }}" class="img-thumbnail mt-2" style="max-height:80px" alt="">
                            @endif
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="form-label">Excerpt</label>
                        <textarea name="excerpt" class="form-control" rows="2" maxlength="500"
                                  placeholder="Short summary shown in listings…">{{ old('excerpt', $blog->excerpt) }}</textarea>
                    </div>

                    <div class="mt-3">
                        <label class="form-label">Content <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control font-monospace" rows="16" required>{{ old('content', $blog->content) }}</textarea>
                        <div class="form-text">HTML is allowed — content is rendered as-is on the public article page.</div>
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input type="hidden" name="is_featured" value="0">
                        <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="isFeatured"
                               {{ old('is_featured', $blog->is_featured ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="isFeatured">Featured post</label>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi {{ $blog->exists ? 'bi-check-lg' : 'bi-plus-lg' }} me-1"></i>
                            {{ $blog->exists ? 'Update Post' : 'Create Post' }}
                        </button>
                        <a href="{{ route('admin.cms.blogs.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        @if($blog->exists && $blog->status === 'published')
                            <a href="{{ route('blogs.show', $blog) }}" target="_blank" class="btn btn-outline-primary ms-auto">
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
