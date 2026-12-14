@extends('layouts.dashboard')
@section('title', 'Resume Builder')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Resume Builder')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Resume Builder</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Resume Builder</h4>
        <p class="text-muted mb-0">Create professional resumes with our templates.</p>
    </div>
    <a href="{{ route('candidate.resume-builder.templates') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Resume</a>
</div>

@if($resumes->isEmpty())
<div class="card"><div class="card-body text-center py-5">
    <div class="gradient-icon mx-auto mb-3" style="width:64px;height:64px;font-size:1.8rem"><i class="bi bi-file-earmark-person"></i></div>
    <h5>No resumes yet</h5>
    <p class="text-muted">Create your first professional resume in minutes.</p>
    <a href="{{ route('candidate.resume-builder.templates') }}" class="btn btn-primary">Choose a Template</a>
</div></div>
@else
<div class="row g-4">
    @foreach($resumes as $resume)
    <div class="col-md-6 col-xl-4">
        <div class="resume-card card">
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
                        <h6 class="mb-0 text-truncate">{{ $resume->title }}</h6>
                        <div class="text-muted xsmall">{{ $resume->template?->name ?? 'Custom template' }}</div>
                    </div>
                    @if($resume->is_primary)<span class="badge badge-soft-primary flex-shrink-0"><i class="bi bi-star-fill me-1"></i>Primary</span>@endif
                </div>
                <div class="text-muted xsmall mb-3">
                    {{ $resume->is_draft ? 'Draft' : 'Complete' }} · {{ $resume->updated_at->diffForHumans() }}
                </div>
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
    @endforeach
</div>
@endif
@endsection
