@extends('layouts.dashboard')
@section('title', 'FAQs')
@section('page_title', 'FAQs')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">FAQs</li>
@endsection

@section('content')
<div class="row g-4">
    {{-- Add form --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h6 class="mb-0 fw-bold">Add FAQ</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.cms.faqs.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Question <span class="text-danger">*</span></label>
                        <input type="text" name="question" class="form-control" required maxlength="255" value="{{ old('question') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Answer <span class="text-danger">*</span></label>
                        <textarea name="answer" class="form-control" rows="5" required maxlength="5000">{{ old('answer') }}</textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label">Category</label>
                            <input type="text" name="category" class="form-control" maxlength="50" placeholder="e.g. general"
                                   value="{{ old('category') }}">
                        </div>
                        <div class="col-5">
                            <label class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3"><i class="bi bi-plus-lg me-1"></i>Add FAQ</button>
                </form>
            </div>
        </div>
    </div>

    {{-- List --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold">All FAQs</h6>
                <span class="badge bg-primary-subtle text-primary border">{{ $faqs->total() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:45%">Question</th>
                            <th>Category</th>
                            <th>Answer</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($faqs as $faq)
                        <tr>
                            <td class="fw-semibold">{{ $faq->question }}</td>
                            <td><span class="badge bg-light text-dark border text-capitalize">{{ $faq->category ?: 'general' }}</span></td>
                            <td class="small text-muted">{{ Str::limit(strip_tags($faq->answer), 70) }}</td>
                            <td>{{ $faq->sort_order }}</td>
                            <td>
                                <span class="badge {{ $faq->is_active ? 'bg-success-subtle text-success border' : 'bg-secondary-subtle text-secondary border' }}">
                                    {{ $faq->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                        data-bs-target="#faqModal{{ $faq->id }}" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.cms.faqs.destroy', $faq) }}" class="d-inline"
                                      onsubmit="return confirm('Delete this FAQ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        {{-- Edit modal --}}
                        <div class="modal fade" id="faqModal{{ $faq->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.cms.faqs.update', $faq) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit FAQ</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Question <span class="text-danger">*</span></label>
                                                <input type="text" name="question" class="form-control" required maxlength="255"
                                                       value="{{ old('question', $faq->question) }}">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Answer <span class="text-danger">*</span></label>
                                                <textarea name="answer" class="form-control" rows="6" required maxlength="5000">{{ old('answer', $faq->answer) }}</textarea>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label class="form-label">Category</label>
                                                    <input type="text" name="category" class="form-control" maxlength="50"
                                                           value="{{ old('category', $faq->category) }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Sort Order</label>
                                                    <input type="number" name="sort_order" class="form-control"
                                                           value="{{ old('sort_order', $faq->sort_order) }}">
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
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-question-circle fs-1 d-block mb-2"></i>
                                No FAQs yet. Add your first one using the form.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($faqs->hasPages())
            <div class="card-footer">{{ $faqs->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
