@extends('layouts.dashboard')
@section('title', 'Career Resources')
@section('page_title', 'Career Resources')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Career Resources</li>
@endsection

@php
    $categories = [
        'career'         => 'Career',
        'interview'      => 'Interview Prep',
        'resume'         => 'Resume',
        'salary'         => 'Salary Guide',
        'general'        => 'General',
    ];
@endphp

@section('content')
<div class="row g-4">
    {{-- Add form --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold">Add Resource</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.cms.resources.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required maxlength="200" value="{{ old('title') }}">
                        <div class="form-text">Slug is generated automatically.</div>
                    </div>
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                @foreach($categories as $val => $label)
                                    <option value="{{ $val }}" {{ old('category') === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Content <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control" rows="8" required>{{ old('content') }}</textarea>
                        <div class="form-text">Plain text or HTML. A short excerpt is auto-generated on the site.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3"><i class="bi bi-plus-lg me-1"></i>Add Resource</button>
                </form>
            </div>
        </div>
    </div>

    {{-- List --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold">All Resources</h6>
                <span class="badge bg-primary-subtle text-primary border">{{ $resources->total() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Excerpt</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($resources as $res)
                        @php
                            $resCat = $res->category ?? $res->type ?? 'general';
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $res->title }}</td>
                            <td><span class="badge bg-light text-dark border text-capitalize">{{ str_replace('_', ' ', $categories[$resCat] ?? $resCat) }}</span></td>
                            <td class="small text-muted" style="max-width:280px">{{ Str::limit(strip_tags($res->content), 80) }}</td>
                            <td>
                                <span class="badge {{ $res->is_active ? 'bg-success-subtle text-success border' : 'bg-secondary-subtle text-secondary border' }}">
                                    {{ $res->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                        data-bs-target="#resModal{{ $res->id }}" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.cms.resources.destroy', $res) }}" class="d-inline"
                                      onsubmit="return confirm('Delete &quot;{{ addslashes($res->title) }}&quot;?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        {{-- Edit modal --}}
                        <div class="modal fade" id="resModal{{ $res->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.cms.resources.update', $res) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Resource — {{ $res->title }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label class="form-label">Title <span class="text-danger">*</span></label>
                                                    <input type="text" name="title" class="form-control" required maxlength="200"
                                                           value="{{ old('title', $res->title) }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Category <span class="text-danger">*</span></label>
                                                    <select name="category" class="form-select" required>
                                                        @foreach($categories as $val => $label)
                                                            <option value="{{ $val }}" {{ old('category', $resCat) === $val ? 'selected' : '' }}>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Content <span class="text-danger">*</span></label>
                                                    <textarea name="content" class="form-control" rows="10" required>{{ old('content', $res->content) }}</textarea>
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-check form-switch">
                                                        <input type="hidden" name="is_active" value="0">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="resActive{{ $res->id }}"
                                                               {{ old('is_active', $res->is_active) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="resActive{{ $res->id }}">Active</label>
                                                    </div>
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
                            <td colspan="5" class="text-center text-muted py-5">
                                <i class="bi bi-mortarboard fs-1 d-block mb-2"></i>
                                No career resources yet. Add your first one using the form.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($resources->hasPages())
            <div class="card-footer">{{ $resources->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
