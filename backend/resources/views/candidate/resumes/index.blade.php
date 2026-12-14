@extends('layouts.dashboard')
@section('title', 'My Resumes')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'My Resumes')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Resumes</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Resumes & Documents</h4>
        <p class="text-muted mb-0">Upload existing resumes or build polished ones with templates.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#uploadResumeModal"><i class="bi bi-upload me-1"></i>Upload</button>
        <a href="{{ route('candidate.resume-builder.templates') }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i>Build Resume</a>
    </div>
</div>

{{-- Upload modal --}}
<div class="modal fade" id="uploadResumeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('candidate.resumes.upload') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-upload me-2 text-primary"></i>Upload Resume</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Resume file</label>
                        <input type="file" name="document" class="form-control" accept=".pdf,.doc,.docx" required>
                        <div class="form-text">PDF, DOC or DOCX — max {{ $maxMb }}MB.</div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Title (optional)</label>
                        <input name="title" class="form-control" placeholder="e.g. Resume 2026" maxlength="150">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Uploaded documents --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-file-earmark-arrow-up me-2 text-primary"></i>Uploaded Resumes</h6>
        <span class="badge badge-soft-secondary">{{ $documents->where('type', 'resume')->count() }}</span>
    </div>
    <div class="card-body">
        @forelse($documents->where('type', 'resume') as $doc)
        <div class="doc-item">
            <div class="gradient-icon" style="width:44px;height:44px"><i class="bi bi-file-earmark-pdf-fill"></i></div>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-truncate">{{ $doc->title ?: $doc->file_name }}</div>
                <div class="text-muted xsmall text-truncate">{{ $doc->file_name }} · {{ $doc->created_at->format('M d, Y') }}</div>
            </div>
            @if($doc->is_primary)<span class="badge badge-soft-primary"><i class="bi bi-star-fill me-1"></i>Primary</span>@endif
            <div class="d-flex gap-1 flex-shrink-0">
                @if(!$doc->is_primary)
                <form method="POST" action="{{ route('candidate.resumes.documents.primary', $doc) }}">@csrf<button class="btn btn-sm btn-outline-primary" title="Set as primary"><i class="bi bi-star"></i></button></form>
                @endif
                <a href="{{ route('candidate.resumes.documents.download', $doc) }}" class="btn btn-sm btn-outline-secondary" title="Download"><i class="bi bi-download"></i></a>
                <form method="POST" action="{{ route('candidate.resumes.documents.destroy', $doc) }}" onsubmit="return confirm('Delete this resume file?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
            </div>
        </div>
        @empty
        <div class="empty-state py-4">
            <i class="bi bi-file-earmark-arrow-up"></i>
            <h5>No uploaded resumes</h5>
            <p>Upload a PDF or DOCX, or build a resume with our templates.</p>
            <div class="d-flex justify-content-center gap-2">
                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadResumeModal">Upload File</button>
                <a href="{{ route('candidate.resume-builder.templates') }}" class="btn btn-primary btn-sm">Build Resume</a>
            </div>
        </div>
        @endforelse
    </div>
</div>

{{-- Built resumes --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-pencil-square me-2 text-primary"></i>Built Resumes</h6>
        <a href="{{ route('candidate.resume-builder.templates') }}" class="small fw-semibold">Browse templates</a>
    </div>
    <div class="card-body">
        <div class="row g-3">
            @forelse($resumes as $resume)
            <div class="col-md-6 col-xl-4">
                <div class="resume-card">
                    <div class="resume-preview">
                        @if($resume->template?->preview_image)
                            <img src="{{ asset('storage/'.$resume->template->preview_image) }}" alt="{{ $resume->template->name }}" class="img-fluid">
                        @else
                            <div class="resume-thumb-placeholder"><i class="bi bi-file-earmark-person"></i></div>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">{{ $resume->title }}</div>
                                <div class="text-muted xsmall">{{ $resume->template?->name ?? 'Custom' }} · {{ $resume->updated_at->diffForHumans() }}</div>
                            </div>
                            @if($resume->is_primary)<span class="badge badge-soft-primary flex-shrink-0"><i class="bi bi-star-fill me-1"></i>Primary</span>@endif
                        </div>
                        <div class="text-muted xsmall mb-3">{{ $resume->is_draft ? 'Draft' : 'Complete' }}</div>
                        <div class="d-flex gap-1 flex-wrap">
                            <a href="{{ route('candidate.resume-builder.edit', $resume) }}" class="btn btn-sm btn-primary flex-fill">Edit</a>
                            <a href="{{ route('candidate.resume-builder.preview', $resume) }}" class="btn btn-sm btn-outline-secondary" target="_blank" title="Preview"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('candidate.resume-builder.download', $resume) }}" class="btn btn-sm btn-outline-success" title="Download PDF"><i class="bi bi-download"></i></a>
                            <form method="POST" action="{{ route('candidate.resume-builder.duplicate', $resume) }}">@csrf<button class="btn btn-sm btn-outline-secondary" title="Duplicate"><i class="bi bi-files"></i></button></form>
                            @if(!$resume->is_primary)
                            <form method="POST" action="{{ route('candidate.resume-builder.primary', $resume) }}">@csrf<button class="btn btn-sm btn-outline-primary" title="Set as primary"><i class="bi bi-star"></i></button></form>
                            @endif
                            <form method="POST" action="{{ route('candidate.resume-builder.destroy', $resume) }}" onsubmit="return confirm('Delete this resume permanently?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="empty-state py-4">
                    <i class="bi bi-file-earmark-person"></i>
                    <h5>No built resumes yet</h5>
                    <p>Create your first professional resume in minutes.</p>
                    <a href="{{ route('candidate.resume-builder.templates') }}" class="btn btn-primary">Choose a Template</a>
                </div>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
