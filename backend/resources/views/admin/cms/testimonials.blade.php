@extends('layouts.dashboard')
@section('title', 'Testimonials')
@section('page_title', 'Testimonials')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Testimonials</li>
@endsection

@section('content')
<div class="row g-4">
    {{-- Add form --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold">Add Testimonial</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.cms.testimonials.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required maxlength="100" value="{{ old('name') }}">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Designation</label>
                            <input type="text" name="designation" class="form-control" maxlength="100" placeholder="e.g. Software Engineer" value="{{ old('designation') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Company</label>
                            <input type="text" name="company" class="form-control" maxlength="100" value="{{ old('company') }}">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Rating</label>
                        <select name="rating" class="form-select">
                            @for($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" {{ old('rating', 5) == $i ? 'selected' : '' }}>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Avatar</label>
                        <input type="file" name="avatar" class="form-control" accept="image/*">
                        <div class="form-text">Optional. Max 1 MB.</div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Content <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control" rows="4" required maxlength="1000">{{ old('content') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3"><i class="bi bi-plus-lg me-1"></i>Add Testimonial</button>
                </form>
            </div>
        </div>
    </div>

    {{-- List --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold">All Testimonials</h6>
                <span class="badge bg-primary-subtle text-primary border">{{ $testimonials->total() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Person</th>
                            <th>Rating</th>
                            <th>Content</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($testimonials as $t)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if($t->avatar)
                                        <img src="{{ asset('storage/'.$t->avatar) }}" class="rounded-circle border" width="36" height="36" style="object-fit:cover" alt="">
                                    @else
                                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold" width="36" height="36" style="width:36px;height:36px">
                                            {{ strtoupper(substr($t->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $t->name }}</div>
                                        <div class="text-muted small">
                                            {{ collect([$t->designation, $t->company])->filter()->implode(', ') ?: '—' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($t->rating)
                                    <span class="text-warning">{{ str_repeat('★', $t->rating) }}{{ str_repeat('☆', 5 - $t->rating) }}</span>
                                @else<span class="text-muted">—</span>@endif
                            </td>
                            <td class="small text-muted" style="max-width:280px">{{ Str::limit($t->content, 90) }}</td>
                            <td>
                                <span class="badge {{ $t->is_active ? 'bg-success-subtle text-success border' : 'bg-secondary-subtle text-secondary border' }}">
                                    {{ $t->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                        data-bs-target="#tmModal{{ $t->id }}" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.cms.testimonials.destroy', $t) }}" class="d-inline"
                                      onsubmit="return confirm('Delete testimonial by {{ addslashes($t->name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        {{-- Edit modal --}}
                        <div class="modal fade" id="tmModal{{ $t->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.cms.testimonials.update', $t) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Testimonial — {{ $t->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label">Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control" required maxlength="100"
                                                           value="{{ old('name', $t->name) }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Designation</label>
                                                    <input type="text" name="designation" class="form-control" maxlength="100"
                                                           value="{{ old('designation', $t->designation) }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Company</label>
                                                    <input type="text" name="company" class="form-control" maxlength="100"
                                                           value="{{ old('company', $t->company) }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Rating</label>
                                                    <select name="rating" class="form-select">
                                                        @for($i = 5; $i >= 1; $i--)
                                                            <option value="{{ $i }}" {{ old('rating', $t->rating) == $i ? 'selected' : '' }}>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
                                                        @endfor
                                                    </select>
                                                </div>
                                                <div class="col-md-8 d-flex align-items-end">
                                                    <div class="form-check form-switch">
                                                        <input type="hidden" name="is_active" value="0">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="tmActive{{ $t->id }}"
                                                               {{ old('is_active', $t->is_active) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="tmActive{{ $t->id }}">Active</label>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Content <span class="text-danger">*</span></label>
                                                    <textarea name="content" class="form-control" rows="4" required maxlength="1000">{{ old('content', $t->content) }}</textarea>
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
                                <i class="bi bi-chat-square-quote fs-1 d-block mb-2"></i>
                                No testimonials yet. Add your first one using the form.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($testimonials->hasPages())
            <div class="card-footer">{{ $testimonials->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
